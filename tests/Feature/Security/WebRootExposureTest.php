<?php
namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebRootExposureTest extends TestCase
{
    public function test_root_htaccess_guards_the_project(): void
    {
        $guard=base_path('.htaccess');
        $this->assertFileExists($guard);
        $contents=file_get_contents($guard);
        $this->assertMatchesRegularExpression('~RewriteRule\s+\^\(\.\*\)\$\s+public/\$1\s+\[L\]~i', $contents);
        $this->assertMatchesRegularExpression('~<IfModule\s+!mod_rewrite\.c>\s*Require\s+all\s+denied\s*</IfModule>~i', $contents);
        $storage=realpath(base_path('storage'));
        $this->assertNotFalse($storage);
        foreach (new \DirectoryIterator(public_path()) as $entry) {
            if ($entry->isDot()) continue;
            $resolved=realpath($entry->getPathname());
            $this->assertNotFalse($resolved, 'Unresolvable public entry: '.$entry->getFilename());
            $storagePrefix=rtrim(strtolower(str_replace('\\','/',$storage)),'/').'/';
            $target=strtolower(str_replace('\\','/',$resolved));
            $this->assertFalse($target === rtrim($storagePrefix,'/') || str_starts_with($target,$storagePrefix), 'Public entry resolves into storage: '.$entry->getFilename());
        }
        $this->assertFileDoesNotExist(public_path('composer.json'));
        $this->assertSame([],glob(public_path('*.sqlite')) ?: []);
    }

    public function test_private_and_source_files_are_not_served(): void
    {
        $base=getenv('WEBROOT_PROBE_BASE');
        if (!$base) $this->markTestSkipped('WEBROOT_PROBE_BASE is required for live Apache probes.');
        $base=rtrim($base,'/');
        $token='webroot-'.bin2hex(random_bytes(24));
        $private='storage/app/private/webroot-probe-'.bin2hex(random_bytes(12)).'.txt';
        $log='storage/logs/webroot-probe-'.bin2hex(random_bytes(12)).'.log';
        $seed=glob(base_path('storage/app/private/seed/manuscript/*/identified.pdf')) ?: [];
        $this->assertNotEmpty($seed,'A real private identified upload is required.');
        $seedPath=str_replace('\\','/',substr($seed[0],strlen(base_path())+1));
        $paths=['composer.json','artisan','vendor/autoload.php','database/database.sqlite','storage/logs/laravel.log',$seedPath,$private,$log];
        try {
            $this->assertNotFalse(file_put_contents(base_path($private),$token));
            $this->assertNotFalse(file_put_contents(base_path($log),$token));
            $control=Http::timeout(5)->get($base.'/robots.txt');
            $exposed=[];
            foreach ($paths as $path) {
                $this->assertFileExists(base_path($path));
                $response=Http::timeout(5)->get($base.'/'.$path);
                $body=$response->body();
                $sameContents=filesize(base_path($path)) > 0 && hash('sha256',$body) === hash_file('sha256',base_path($path));
                if (!in_array($response->status(),[403,404],true) || str_contains($body,$token) || $sameContents) $exposed[]='EXPOSED '.$path.' ('.$response->status().')';
            }
            $this->assertSame(200,$control->status(),"Positive control robots.txt failed (".$control->status().").\n".implode("\n",$exposed));
            $this->assertSame([], $exposed, implode("\n",$exposed));
        } finally {
            if (is_file(base_path($private))) unlink(base_path($private));
            if (is_file(base_path($log))) unlink(base_path($log));
        }
    }
}
