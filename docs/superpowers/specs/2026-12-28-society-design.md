# Sociedade digital Sutoorii — vitrine e gestão

Aprovado por Marcos: vitrine pública de agência de marketing, referência editorial de agências de audiovisual, com identidade Sutoorii própria, sem contratação automática nesta etapa. Preservar ofertas e valores existentes. A faixa de clientes mostra exclusivamente perfis Instagram, não posts; administrador cadastra um @; link leva ao perfil. Não inventar clientes, métricas, resultados ou depoimentos.

Separar catálogo Society e identidade Tickets: manter dados no banco Society e usar a sessão já autenticada do Tickets (incluindo Turnstile). Preferir autorização por código temporário de uso único com PKCE e callback fixo, evitando copiar hashes, credenciais ou banco de chamados. Somente usuário interno ativo, verificado, com permissão de integração e autorizado explicitamente pelo Society pode gerenciar. Inicialmente somente a conta administrativa confirmada. Sem conta/senha alternativa. Sessão curta e revogação central. Contatos comerciais por e-mail oficial, sem envio automático.

Publicar por main -> GitHub Actions -> FTPS exclusivo Society. Verificar TLS, bloquear configuração privada antes de publicar e verificar cada arquivo público por hash.
