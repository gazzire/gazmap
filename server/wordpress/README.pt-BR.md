# O seu servidor de localização ao vivo

[English](README.md)

A localização ao vivo vai para o **seu** site WordPress. Nada passa pelo do autor.

1. Copie `gazmap-live.php` para `wp-content/mu-plugins/` no seu site (crie a pasta se não existir).
2. No WordPress, deixe os links permanentes em qualquer opção que não seja "Padrão".
3. No app, ligue a localização ao vivo em Ajustes e escreva o endereço do seu site.

O site precisa usar HTTPS. Quem souber o endereço do seu site consegue abrir uma sessão nele (20 por hora por rede); as sessões expiram em 2 dias.

Testar sem WordPress: `php server/wordpress/teste.php`
