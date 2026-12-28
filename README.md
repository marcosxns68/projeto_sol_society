# Sutoorii Society

Vitrine comercial de marketing digital da Sutoorii Labs, em https://society.sutoorii.com/.
O site apresenta serviços audiovisuais, gestão de Instagram e estratégia; não realiza contratações nem cobranças automáticas. Os preços iniciais do protótipo são preservados.

## Gestão

Acesse /admin.php e autentique-se no Sutoorii Tickets. O acesso depende de identidade interna verificada, autorização pelo Tickets e lista administrativa própria do Society. Configure a variável de repositório SOCIETY_ADMIN_EMAIL com os e-mails autorizados, separados por vírgula (padrão marcos@sutoorii.com).
Os dados do catálogo são armazenados no banco Society, sem copiar o banco de usuários Tickets. O cadastro de clientes usa somente o @ do perfil Instagram, sem coletar posts ou métricas. Cada perfil publicado abre a conta do Instagram.

## Deploy

A branch main publica exclusivamente arquivos listados pelo workflow para a pasta Society na Hostoo com o usuário FTPS restrito. Secrets próprios do repositório: FTP_PASSWORD, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD. A configuração PHP é gerada somente no runner e enviada após o bloqueio HTTP da pasta privada ser confirmado. Não comitar credenciais nem alterar os bancos dos outros sistemas. A página anterior permanece publicada caso o backend não responda durante a preparação. A validação compara arquivos públicos com o commit.

## Testes

PHP 8.2+: php tests/catalog.php e php tests/identity.php; node --check assets/site.js. A integração usa códigos opacos PKCE e verificação remota de sessão no Tickets. O catálogo cria duas tabelas próprias de forma idempotente; não apaga tabelas ou registros.
