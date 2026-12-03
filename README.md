# CONECTA — Plataforma de portfólio e gestão

Site institucional e portfólio da **CONECTA — Agência de Marketing**, com painel administrativo próprio. Tudo o que aparece no site — projetos, vídeos, clientes, categorias, serviços, textos e contatos — é gerenciado pelo painel, sem editar código.

> **Criando conexões que vão além do digital.**

---

## 1. O que vem pronto

**Site público**
- **Início**, com as 7 seções da direção criativa: Apresentação, Showreel, Projetos selecionados, Soluções, Clientes, Institucional e Conversão.
- **Portfólio** com as categorias internas **Conecta Motion**, **Conecta Social**, **Conecta Studio**, **Conecta Branding** e **Conecta Performance**. Cada uma tem a sua própria experiência:
  - *Motion*: galeria escura que preserva a proporção de vídeos verticais e horizontais, filtros por tipo de produção, player ampliado e feed vertical em tela cheia no celular (deslizar para o próximo vídeo).
  - *Social*: publicações e carrosséis navegáveis por gestos.
  - *Studio*: séries fotográficas com ampliação, zoom por pinça e navegação por gestos.
  - *Branding*: apresentação editorial, com paleta cromática e tipografia do projeto.
  - *Performance*: estudos de caso, com indicadores reais informados no painel.
- **Página de cada projeto**, adaptada ao formato (vídeo, publicação estática, carrossel, galeria, identidade visual, campanha ou multimídia), com navegação para o próximo projeto.
- **Serviços**, **Sobre a Conecta** e **Contato**. O formulário de contato chega no painel e, se você quiser, também por e-mail.
- **Portfólios personalizados**: links privados com uma seleção de projetos para um cliente específico, prontos para enviar por WhatsApp. Não aparecem no menu nem no Google.
- Prévia bonita do link no WhatsApp e nas redes (Open Graph), mapa do site para o Google e página 404.

**Painel administrativo** (`seudominio.com.br/admin`)
- Visão geral · Projetos · Produções audiovisuais · Biblioteca de mídias · Clientes · Categorias · Serviços · Portfólios personalizados · Solicitações comerciais · Personalização do site · Configurações.
- **Novo projeto**: você escolhe o formato logo de início (Vídeo, Publicação estática, Carrossel, Galeria fotográfica, Identidade visual, Campanha ou Projeto multimídia), e o editor se adapta a ele.
- **Upload direto do computador e do celular**: os vídeos são enviados em partes, com barra de progresso, velocidade e tempo restante. Se a conexão cair, o envio é retomado automaticamente; se a página for fechada, basta selecionar o mesmo arquivo de novo para continuar de onde parou. A capa do vídeo é gerada no próprio envio e pode ser trocada.
- Ordenação por arrastar (também no celular), destaque na página inicial, publicação e rascunho com pré-visualização, além de exportação das solicitações em CSV.

**Conteúdo inicial**: os textos da direção criativa, as cinco categorias e os cinco serviços correspondentes. **Não há projetos, clientes, depoimentos nem números fictícios.** Tudo pode ser editado.

---

## 2. Requisitos

| Item | Mínimo |
|---|---|
| PHP | 8.0 ou superior (recomendado 8.2 ou 8.3) |
| Extensões | `pdo_sqlite` e `fileinfo` (obrigatórias); `gd` (recomendada, gera versões leves das imagens) |
| Servidor | Apache, LiteSpeed ou Nginx |
| Banco de dados | Nenhum a configurar: a plataforma usa SQLite, criado automaticamente |
| Espaço em disco | Proporcional aos vídeos. Comece com pelo menos 20 GB livres |

Hostinger, HostGator, Locaweb, KingHost e similares atendem a esses requisitos nos planos de hospedagem de sites.

---

## 3. Como publicar

### 3.1 Hospedagem compartilhada (Hostinger, HostGator, Locaweb, cPanel ou hPanel)

1. **Escolha o PHP 8.2 ou 8.3** no painel da hospedagem (em hPanel: *Avançado → Configuração do PHP*; em cPanel: *Selecionar versão do PHP*).
2. **Ative o SSL** (certificado gratuito) para o domínio.
3. Abra o **Gerenciador de Arquivos**, entre na pasta pública do domínio (normalmente `public_html`) e envie o arquivo `conecta-plataforma.zip`.
4. **Extraia o zip ali mesmo.** Os arquivos devem ficar direto na pasta pública: `index.php`, `.htaccess`, `.user.ini`, `app/`, `assets/`, `storage/`, `uploads/`.
   - Os arquivos que começam com ponto (`.htaccess`, `.user.ini`) são essenciais. Se você enviar por FTP, ative a exibição de arquivos ocultos.
5. Confira as **permissões**: as pastas `storage` e `uploads` precisam permitir escrita (755; se o instalador acusar erro, use 775).
6. Acesse **https://seudominio.com.br** e o **instalador** abre sozinho. Ele verifica o servidor e cria o seu acesso de administrador.
7. Depois de instalado, o painel fica em **https://seudominio.com.br/admin**.
8. *(Recomendado)* Force o HTTPS: no arquivo `.htaccess`, apague o `#` do começo das três linhas abaixo de “Força HTTPS”.

**Instalando em uma subpasta** (ex.: `seudominio.com.br/site`): extraia dentro da subpasta e, no `.htaccess`, ative a linha `RewriteBase /site/`.

### 3.2 VPS com Nginx

1. Copie os arquivos para `/var/www/conecta` e dê a posse ao usuário do PHP: `sudo chown -R www-data:www-data /var/www/conecta`.
2. Instale o PHP-FPM com as extensões `sqlite3`, `gd` e `mbstring` (ex.: `sudo apt install php8.3-fpm php8.3-sqlite3 php8.3-gd php8.3-mbstring`).
3. Use o arquivo `nginx.conf.exemplo` como base (ajuste `server_name`, `root` e o socket do PHP), depois rode `sudo nginx -t && sudo systemctl reload nginx`.
4. Ative o HTTPS com `sudo certbot --nginx`.
5. Acesse o domínio para abrir o instalador.

No Nginx, o `.htaccess` não vale: as regras de segurança equivalentes já estão no `nginx.conf.exemplo`.

### 3.3 Vercel + Supabase

A Vercel não tem disco permanente nem executa PHP por padrão. Por isso, nela a plataforma roda com o runtime `vercel-php` (configurado em `vercel.json`), guarda o banco no **Postgres do Supabase** e os vídeos e imagens no **Supabase Storage**. Os arquivos vão direto do navegador para o Supabase, em partes e com retomada, sem passar pelo limite de 4,5 MB por requisição da Vercel.

Variáveis de ambiente do projeto na Vercel (*Settings → Environment Variables*):

| Variável | Valor |
|---|---|
| `DATABASE_URL` | String do **Transaction pooler** (porta 6543) do Supabase: `postgresql://USUARIO.REF:SENHA@aws-X-REGIAO.pooler.supabase.com:6543/postgres?sslmode=require` |
| `SUPABASE_URL` | `https://REF.supabase.co` |
| `SUPABASE_SERVICE_ROLE_KEY` | Chave **service_role** (ou *secret*) do Supabase. Fica só no servidor; nunca a coloque no navegador |
| `SUPABASE_ANON_KEY` | Chave pública (*anon* ou *publishable*) |
| `SUPABASE_BUCKET` | Nome do bucket público das mídias (padrão: `conecta`) |

As tabelas são criadas automaticamente na primeira conexão. O bucket precisa existir e ser **público** (crie no painel do Supabase, em *Storage*). Depois de configurar, publique de novo e acesse o domínio: o instalador confere a conexão e cria o acesso de administrador.

Observações:
- O limite de tamanho por arquivo é o do plano do Supabase (no plano gratuito, 50 MB por arquivo). Para vídeos maiores, ajuste em *Storage → Settings* num plano pago.
- As versões reduzidas das imagens são geradas no próprio navegador durante o envio.
- *Configurações → Baixar cópia do banco de dados* gera um arquivo JSON com todas as tabelas. Os arquivos de mídia ficam no bucket do Supabase.
- O aviso por e-mail do formulário de contato usa a função `mail()` do PHP, e a Vercel não tem servidor de e-mail para enviá-lo. As solicitações continuam chegando normalmente no painel.
- Sem essas variáveis, a plataforma volta a usar SQLite e a pasta `uploads`, como nas seções 3.1 e 3.2.

---

## 4. Primeiros passos no painel

A **Visão geral** mostra uma lista de primeiros passos que some quando tudo estiver pronto:

1. **Personalização do site → Contato e redes**: WhatsApp, e-mail, Instagram e demais redes.
2. **Personalização do site → Showreel**: envie o showreel da agência. Opcionalmente, envie também um **loop curto** (até 15 s, sem som e leve) para a moldura do topo da página inicial.
3. **Novo projeto**: escolha o formato, envie os arquivos, preencha título, cliente e textos, selecione **Publicado** e marque **Destacar na página inicial** nos melhores trabalhos.
4. **Clientes**: cadastre as logomarcas e marque **Exibição autorizada pelo cliente**. Só as marcas autorizadas aparecem no site.
5. **Portfólios personalizados**: monte uma seleção para um cliente e use os botões **Copiar link** ou **Enviar por WhatsApp**. O painel mostra quantas vezes o link foi aberto.
6. **Solicitações comerciais**: acompanhe os contatos (Nova → Em andamento → Respondida) e responda pelo WhatsApp com um toque.

Nos títulos, o trecho entre `*asteriscos*` fica em peso leve, como na direção criativa: `Criando conexões *que vão além do digital.*`

---

## 5. Vídeos: recomendações

- **Formato mais compatível: MP4 (H.264 + áudio AAC).** Ele toca em qualquer navegador e celular.
- **iPhone**: por padrão o iPhone grava em HEVC. O Safari reproduz esse formato, mas alguns navegadores no Windows e no Android podem não reproduzir. Para garantir, exporte em MP4/H.264, ou ative no iPhone *Ajustes → Câmera → Formatos → Mais Compatível*. O painel avisa quando o navegador não consegue ler um vídeo enviado.
- **Peso**: para abrir rápido no celular, prefira versões em 1080p entre 5 e 8 Mbps (30 segundos ficam com cerca de 20 a 30 MB). O limite por arquivo é ajustável em *Configurações* (padrão de 2 GB).
- **Verticais e horizontais** mantêm a proporção original em todo o site. No celular, os verticais abrem em tela cheia, com navegação por deslize.
- **Capas**: geradas automaticamente no envio. Para trocar, use *Trocar capa do vídeo* no editor ou na Biblioteca de mídias.
- **Conexão instável**: o envio se recupera sozinho. Se a página for fechada, selecione o mesmo arquivo de novo e o envio continua de onde parou.

Imagens muito grandes são otimizadas no próprio navegador antes do envio (até 3200 px), e o servidor gera versões leves para cada tamanho de tela.

---

## 6. Identidade visual aplicada

- **Logomarca**: o arquivo original foi usado como elemento gráfico, apenas com o fundo removido, sem redesenho nem fonte substituta. A partir dele foram geradas:
  - a versão para fundos escuros (o roxo institucional vira branco; o E e o A mantêm o violeta original);
  - a versão negativa, toda branca;
  - a versão reduzida, sem a assinatura “Agência de Marketing”, para o cabeçalho, onde a assinatura ficaria ilegível;
  - o símbolo A, usado no favicon e no ícone do celular.
- **Cores**, refinadas a partir do arquivo da logomarca: roxo institucional `#3E0479`, violeta vibrante `#8A11FF`, roxo intermediário `#5404C5`, preto arroxeado `#100918`, lavanda suave `#F4EFFA` e branco.
- **Tipografia**: Manrope em pesos contrastantes nos títulos (800 contra 200, o peso da logo contra a leveza da assinatura) e Inter nos textos e no painel.
- **Sistema gráfico**: o **Λ** da letra A (62°), presente na moldura do showreel, no botão de play, nas setas e na seção final; a **dobra do E** (45°), que vira marcador de seção, faixa institucional e cantos chanfrados; e uma **linha de conexão** que atravessa as seções e se liga a cada título.

---

## 7. Backup e manutenção

- **Banco de dados**: *Configurações → Baixar cópia do banco de dados*.
- **Arquivos**: guarde periodicamente a pasta `uploads` (pelo gerenciador de arquivos, por FTP ou pelo backup automático da hospedagem).
- **Restaurar**: recoloque `storage/conecta.sqlite` e a pasta `uploads`.
- **Atualizar a plataforma**: substitua `app/`, `assets/` e `index.php`. Não apague `storage/` nem `uploads/`.

---

## 8. Segurança

- Senhas armazenadas com hash (bcrypt), bloqueio temporário após tentativas repetidas e proteção CSRF em todas as ações do painel.
- Arquivos validados pelo conteúdo real, não só pela extensão. Arquivos SVG são higienizados e a pasta `uploads` não executa scripts.
- As pastas `app/` e `storage/` (código e banco) ficam bloqueadas para acesso externo.
- O painel e os portfólios personalizados não são indexados pelos buscadores.
- Mantenha o PHP da hospedagem atualizado e use uma senha forte.

---

## 9. Solução de problemas

| Sintoma | O que fazer |
|---|---|
| Erro 500 logo após extrair | Algumas hospedagens não aceitam as linhas `php_value` do `.htaccess`. Apague o bloco “Ajustes de PHP” do `.htaccess` (o `.user.ini` já cuida disso). |
| Páginas internas dão “404 Not Found” | O `.htaccess` não foi enviado ou o servidor não lê esse arquivo. Envie os arquivos ocultos ou peça ao suporte para ativar o `mod_rewrite`. |
| Instalador acusa pasta sem permissão | Ajuste `storage` e `uploads` para 755 ou 775 no gerenciador de arquivos. |
| Vídeo não toca em algum navegador | Provavelmente está em HEVC. Reenvie em MP4/H.264 (veja a seção 5). |
| Aviso de nova solicitação não chega por e-mail | O aviso usa o envio de e-mails da hospedagem. Verifique em *Configurações* e confira a caixa de spam. As solicitações sempre ficam salvas no painel. |
| Esqueci a senha | Outro administrador pode criar um novo acesso em *Configurações*. Se não houver outro, peça ajuda a quem administra a hospedagem. |

**Observações**
- As fontes Manrope e Inter são carregadas do Google Fonts.
- Não há conversão de vídeo no servidor (hospedagens compartilhadas não oferecem esse recurso): cada vídeo é exibido no formato em que foi enviado.

---

## 10. Estrutura de pastas

```
index.php            ponto de entrada
.htaccess, .user.ini configuração do Apache/LiteSpeed e do PHP
nginx.conf.exemplo   configuração para VPS com Nginx
app/                 código da plataforma (rotas, telas, regras)
assets/              estilos, scripts e arquivos da marca
storage/             banco de dados, sessões e envios em andamento (protegida)
uploads/             vídeos e imagens publicados
```
