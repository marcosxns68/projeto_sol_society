# Sutoorii Society

Vitrine comercial de marketing digital da Sutoorii Labs, em https://society.sutoorii.com/.
O site apresenta serviços audiovisuais, gestão de Instagram e estratégia; não realiza contratações nem cobranças automáticas. Os preços iniciais do protótipo são preservados.

## Gestão

Acesse /admin.php e autentique-se no Sutoorii Tickets. O acesso depende de identidade interna verificada e da permissão individual `society.manage` (Acesso administrativo à Society) no Tickets. O Tickets confirma essa autorização em cada sessão; não é mais necessário editar uma lista de e-mails no GitHub. Revogue a permissão no cadastro do usuário para cortar o acesso.
Os dados do catálogo são armazenados no banco Society, sem copiar o banco de usuários Tickets. O cadastro de clientes usa somente o @ do perfil Instagram, sem coletar posts ou métricas. Cada perfil publicado abre a conta do Instagram.

## Deploy

A branch main publica exclusivamente arquivos listados pelo workflow para a pasta Society na Hostoo com o usuário FTPS restrito. Secrets próprios do repositório: FTP_PASSWORD, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD. A configuração PHP é gerada somente no runner e enviada após o bloqueio HTTP da pasta privada ser confirmado. Não comitar credenciais nem alterar os bancos dos outros sistemas. A página anterior permanece publicada caso o backend não responda durante a preparação. A validação compara arquivos públicos com o commit.

## Testes

PHP 8.2+: php tests/catalog.php e php tests/identity.php; node --check assets/site.js. A integração usa códigos opacos PKCE e verificação remota de sessão no Tickets. O catálogo cria duas tabelas próprias de forma idempotente; não apaga tabelas ou registros.
