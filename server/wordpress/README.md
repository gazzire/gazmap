# Your own live location server

[Português](README.pt-BR.md)

Live location goes to **your** WordPress site. Nothing goes through the author's.

1. Copy `gazmap-live.php` to `wp-content/mu-plugins/` on your site (create the folder if needed).
2. In WordPress, keep permalinks set to anything other than "Plain".
3. In the app, turn on live location in Settings and type your site address.

The site must use HTTPS. Anyone who knows your site address can start a session on it (20 per hour per network); sessions expire in 2 days.

Test without WordPress: `php server/wordpress/teste.php`
