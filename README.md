# Lets Cookies

Plugin WordPress da Lets Marketing: ferramenta de apoio à adequação à LGPD no gerenciamento de cookies e tecnologias semelhantes (aviso de cookies e registro de consentimento).

**Status:** `0.9.3` (correções técnicas; nenhum texto ao visitante mudou). A `0.9.1` foi aprovada juridicamente por Nikolas Gói em 16/12/2026 (falta a revisão dos textos em inglês), condicionado à homologação técnica e à configuração de cada site conforme as ferramentas que ele realmente usa.

## Princípios

1. **Zero requisições externas antes do consentimento.** Banner, estilos e scripts do plugin vêm do próprio site.
2. **Registro local.** O consentimento fica no banco do WordPress do cliente.
3. **Escolha real.** Aceitar, Rejeitar e Personalizar com o mesmo destaque; nada pré-marcado.
4. **O plugin controla o que carrega.** GA4, Clarity, RD Station, Meta e LinkedIn entram pelo painel, nunca colados no tema.

Os requisitos vêm do *Guia Orientativo Cookies e Proteção de Dados Pessoais* (ANPD, out/2022).

## O que já faz

- Banner de 1º nível (Rejeitar / Personalizar / Aceitar) e painel de 2º nível com uma chave por categoria, desligada por padrão.
- Categorias: Necessários (sempre ativos), Analíticos, Conteúdo incorporado e Marketing, ativadas por site.
- Integrações GA4, Google Tag Manager, Microsoft Clarity, RD Station, Google Ads, Meta Pixel e LinkedIn Insight: os scripts saem como `type="text/plain"` e só rodam após o consentimento da categoria.
- Google Consent Mode v2 (tudo negado por padrão) e API de consentimento do Clarity. A cada escolha, o evento `lets_cookies_consent` vai para o dataLayer, para gatilhos do Tag Manager.
- Bloqueio na página inteira: scripts e iframes que outros plugins ou o tema carregam por conta própria (Site Kit, plugin do RD Station, YouTube, AddToAny, Hotjar, Meta, LinkedIn, TikTok, Bing, Tag Manager colado no tema) viram `text/plain` com a categoria certa; pixels em `<noscript>` são retirados. O que for encontrado entra sozinho na lista de cookies. Exceções com o atributo `data-lets-ignore` ou o filtro `lets_cookies_block_rules`.
- Situação do site (aba Geral): tabela com cada ferramenta encontrada, por onde ela entra (Integrações, Site Kit, plugin do RD Station, outro plugin ou o tema) e se está tudo certo. Avisa quando a ferramenta está instalada duas vezes, quando o código aparece repetido na página, quando a categoria está desligada e quando há outro gerenciador de cookies ativo (CookieYes, Complianz e outros, também com aviso em todo o painel). O botão "Verificar o site agora" abre a página inicial como um visitante e atualiza a lista.
- Regras da ANPD revisadas na 0.8.0: banner como primeiro elemento da página (teclado e leitor de tela), código da escolha no painel de preferências para o visitante pedir comprovação, busca por esse código na aba Registro, aviso quando entram ferramentas novas depois da versão publicada (com o botão "Pedir consentimento de novo"), aviso quando falta o canal do encarregado e quando o contraste fica abaixo de 4,5:1, e reCAPTCHA listado como necessário sem ser bloqueado.
- Revisão jurídica na 0.9.0: textos do aviso, do painel e das categorias reescritos (PT e EN), nova categoria Funcionais ou de preferências, validade da escolha (180 dias) separada da guarda das evidências, registro sem IP e sem página, cada registro apontando para a "foto" do aviso apresentado (texto, categorias, cookies, links e idioma; exportável em "Avisos apresentados"), origem da escolha (aviso, painel ou conteúdo), ação "alterou", e autorização de conteúdo incorporado por provedor ("Carregar este conteúdo" libera só aquele provedor, listado no painel com opção de remover). Textos padrão antigos são trocados automaticamente; textos personalizados ficam.
- Aprovação jurídica na 0.9.1: texto de política gerado pelo plugin passa a indicar o legítimo interesse (art. 7º, IX, e art. 10) para os cookies estritamente necessários e a finalidade do código gerado a partir do IP (limitar envios em excesso, até 10 minutos, fora do registro); linha de finalidade para cookies funcionais; nome padronizado da ferramenta.
- Segurança e bloqueio na 0.9.2:
  - bloqueio também de pixel no mesmo script do reCAPTCHA, de iframes com carregamento tardio ou sem aspas, de pixels em imagem e de scripts adiados por plugins de cache (WP Rocket, LiteSpeed, Perfmatters);
  - páginas muito grandes não saem mais em branco;
  - `lets_cookies_embed()` só aceita endereços `http` e `https`;
  - limite de envios em janela fixa de 10 minutos, com limpeza dos códigos vencidos;
  - registros gravados um por vez e encadeados por HMAC. Para a conferência continuar valendo depois de trocar as chaves do WordPress, defina `LETS_COOKIES_LOG_KEY` no `wp-config.php` antes de o site ir para o ar.
- Revogação na 0.9.3: ao recusar ou revogar, o site apaga os cookies próprios de todas as ferramentas conhecidas (Google Analytics e Ads, Clarity, Hotjar, Meta, TikTok, Bing, RD Station, LinkedIn) e os cadastrados na aba Serviços e cookies. Confere de novo na página seguinte, caso a ferramenta tenha regravado algum. Cookies de terceiros (gravados em outro domínio) e cookies HttpOnly não podem ser apagados pelo site.
- Painel na 0.9.4: a Situação do site passa a avisar sobre a chave dos registros (`LETS_COOKIES_LOG_KEY`), as tarefas automáticas que dependem de visitas (com o comando de cron pronto), site nunca verificado ou verificado há mais de 30 dias e problemas nos serviços cadastrados. Na aba Serviços e cookies, cada serviço mostra os seus problemas (cookie de login, carrinho, idioma ou segurança fora de "Estritamente necessários", que seria apagado de quem recusa; cookie sem finalidade; categoria desligada) e ganhou a opção "Remover este serviço ao salvar". Botão "Ver o aviso como visitante", que abre o site com o banner sem gravar escolha nem criar registro (`?lets-cookies-preview=1`). Registro com data e hora no fuso do site (o CSV continua em UTC). Aviso ao sair de uma aba com alterações não salvas.
- Política e painel na 0.9.5: cada categoria ligada lista as ferramentas dela ("Ferramentas: …"), inclusive as que não têm cookies cadastrados, como os botões de compartilhar do AddToAny. Antes, uma categoria sem cookie cadastrado sumia da política, embora o aviso pedisse consentimento para ela. A lista também entra na "foto" do aviso apresentado. Cookies de idioma (qTranslate, Polylang) deixam de ser marcados como erro fora de "Estritamente necessários", seguindo a classificação da revisão jurídica (funcionais).
- Nome na 0.9.6: o plugin aparece como "LETS Cookies" no painel, no menu, nos avisos e na lista de plugins, e o link "Lets Marketing" da lista de plugins leva a https://www.letsmarketing.com.br/.
- Vídeo na 0.9.7: em temas que embrulham o vídeo numa caixa própria (FitVids e similares), o vídeo liberado aparecia com um espaço em branco do mesmo tamanho em cima. Agora a caixa do tema ocupa a do LETS Cookies em vez de somar altura.
- Textos em inglês na 0.9.8: aviso, painel, cookies e política com a revisão de idioma do Nikolas (dez/2026), com os erros de digitação corrigidos. Em português, o botão do vídeo passa a "Autorizar conteúdos deste provedor", a ANPD passa a Agência Nacional de Proteção de Dados e o prazo de resposta segue o art. 19 (formato simplificado imediato ou declaração completa em até 15 dias). Sites que não editaram os textos recebem os novos sozinhos ao atualizar.
- Aba Integrações com instruções para o time de performance: onde achar cada ID e aviso no próprio campo quando a ferramenta já está instalada por outro caminho.
- Aba Serviços e cookies: cadastro de outras ferramentas (nome, categoria, empresa, cookies e script) e escolha dos provedores de vídeo/mapa usados no site, sem código no tema.
- Iframes de YouTube (trocado por youtube-nocookie), Vimeo, Spotify e Google Maps no conteúdo viram um aviso com o botão "Carregar conteúdo".
- Registro de consentimento em tabela própria: ID aleatório, data UTC, versão da política, escolha por categoria e HMAC encadeado ao registro anterior, sem IP nem página. O botão "Conferir integridade" refaz a sequência. Exportação CSV e limpeza automática pelo prazo configurado.
- Versão da política: ao aumentar o número, o banner volta a pedir consentimento a todos.
- Sites bilíngues (qTranslate-XT, Polylang ou idioma do WordPress): na versão em inglês, banner, painel, categorias, tabela de cookies, prazos e aviso dos vídeos saem em inglês, e os links da Política apontam para a página em /en/. Textos em inglês editáveis na aba Textos.
- Revogação: botão flutuante e links "Preferências de cookies"; ao revogar, os cookies próprios das categorias não autorizadas são apagados e a página recarrega.

## Uso nos temas

```php
// Vídeo, mapa ou podcast já bloqueado:
echo lets_cookies_embed( 'https://www.youtube.com/embed/ID', array( 'title' => 'Vídeo institucional' ) );

// Script próprio bloqueado por categoria:
echo lets_cookies_script( 'analytics', 'console.log("só após consentimento");' );
```

Link que reabre as preferências (rodapé), sem editar o tema: item pronto em Aparência > Menus (caixa Lets Cookies, bilíngue com qTranslate), bloco "Preferências de cookies" ou shortcode `[lets_cookies_preferencias]`. No tema: `echo lets_cookies_preferences_link();`. Qualquer link terminado em `#lets-cookies` também abre o painel.

Tabela de cookies na Política: shortcode `[lets_cookies_tabela]` (ou `[lets_cookies_table]`), igual à lista do banner e no idioma da página. Atributos: `descricao="nao"` e `titulo="h4"`.
Aviso de privacidade completo gerado pelo plugin: shortcode `[lets_cookies_politica]`, com os dados da aba Política de privacidade (controlador, canal, Encarregado, formulários, prazos). Doze seções, em português ou inglês conforme a página; finalidades, bases legais, fornecedores e transferência internacional se ajustam às ferramentas ativas, e a seção de cookies tem a âncora `#politica-de-cookies`. Texto-padrão pendente de revisão jurídica.

Para estender o catálogo: filtro `lets_cookies_catalog`. Para outros provedores de iframe: filtro `lets_cookies_embed_providers`. Evento JS após cada escolha: `document.addEventListener('lets_cookies_consent', …)`.

## Desinstalação

O registro de consentimento **é mantido** ao desinstalar, porque é prova para o cliente. Para apagar tudo, defina `LETS_COOKIES_DELETE_DATA` como `true` no `wp-config.php` antes de remover.

## Próximos passos

- Verificador automático (navegador sem interface) que confirma zero requisições externas antes da escolha.
- Atualização pelo wp-admin (Plugin Update Checker), com o endereço em `LETS_COOKIES_UPDATE_URL`.
- Pacotes assinados.
- Confirmar os prazos marcados como "confirmar" no catálogo.
