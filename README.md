# ORD Research Portal

## Serving

For production and shared hosting, configure the web server's document root to the project's `public/` directory. For example, an Apache virtual host can use:

```apache
<VirtualHost *:80>
    ServerName ord-portal.local
    DocumentRoot "C:/xampp8/htdocs/ord-portal/public"
    <Directory "C:/xampp8/htdocs/ord-portal/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

For local development, run `php -d error_reporting=0 artisan serve` and either `npm run build` or `npm run dev` for frontend assets.

The project-root `.htaccess` guards the `htdocs/ord-portal` layout. The UI is not supported under the `/ord-portal` subpath because its pages use root-absolute URLs; serve it from a document root instead.
