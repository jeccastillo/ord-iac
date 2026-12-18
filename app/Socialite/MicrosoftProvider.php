<?php
namespace App\Socialite;
use Laravel\Socialite\Two\{AbstractProvider,ProviderInterface,User};
use Illuminate\Support\Arr;
class MicrosoftProvider extends AbstractProvider implements ProviderInterface {
    protected $scopes=['openid','profile','email','User.Read'];
    protected $scopeSeparator=' ';
    private function tenant(): string { $tenant=config('services.microsoft.tenant'); abort_unless(is_string($tenant) && preg_match('/^[0-9a-fA-F-]{36}$/D',$tenant),503); return $tenant; }
    protected function getAuthUrl($state) { return $this->buildAuthUrlFromBase('https://login.microsoftonline.com/'.$this->tenant().'/oauth2/v2.0/authorize',$state); }
    protected function getTokenUrl() { return 'https://login.microsoftonline.com/'.$this->tenant().'/oauth2/v2.0/token'; }
    protected function getUserByToken($token) {
        $response=$this->getHttpClient()->get('https://graph.microsoft.com/v1.0/me', ['headers'=>['Authorization'=>'Bearer '.$token,'Accept'=>'application/json']]);
        return json_decode((string) $response->getBody(),true,512,JSON_THROW_ON_ERROR);
    }
    protected function mapUserToObject(array $user) { return (new User)->setRaw($user)->map(['id'=>Arr::get($user,'id'),'name'=>Arr::get($user,'displayName'),'email'=>Arr::get($user,'mail')]); }
}
