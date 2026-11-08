# Guia do mee-lang

Para quem instala o plugin no seu site WordPress. Os itens do painel estão
escritos entre aspas, exatamente como aparecem no plugin.

## 1. O que ele faz

O mee-lang traduz o site para vários idiomas criando, para cada página, uma
**página WordPress real**: mesmo conteúdo, mesmo editor, endereços separados
(`/it/...`). Não é um tradutor "em tempo real" que esconde o texto: o que os
visitantes veem é um post real, que o Google indexa e que pode ser corrigido
manualmente como qualquer outra página.

Três coisas que mudam em relação aos outros plugins:

- a loja WooCommerce está incluída, mesmo no plano gratuito (site + um idioma);
- cada idioma tem seu próprio título, descrição e alt das fotos, com hreflang e
  dados estruturados para pesquisa;
- após uma importação de outro plugin, o mee-lang **verifica** as traduções e
  propõe correções (veja o ponto 6).

## 2. Instalação e primeiros idiomas

1. Plugin > Adicionar novo > Enviar plugin, escolha o zip, Instalar, Ativar.
2. O menu **mee-lang** será aberto. A primeira aba é **Idiomas**.
3. Em "Adicionar idioma", escolha o idioma a ser adicionado ao do site e
   pressione "Adicionar idioma".

O plano gratuito cobre o idioma do site mais um. Com o plano pago
(componente mee-lang Pro), adicionam-se os outros idiomas.

## 3. As seis abas

- **Idiomas**: quais idiomas existem, qual é o do site, o seletor de
  idiomas (onde exibi-lo: menu, rodapé da página, menu suspenso).
- **Traduzir**: o trabalho. "Criar cópias de tudo o que não existe" prepara uma
  cópia em rascunho para cada página, artigo e produto; "Fazer a tradução do texto pelo
  provedor escolhido nas Configurações" traduz (é necessária a chave API do cliente).
- **Loja**: as escolhas para WooCommerce (produtos, variações, categorias, carrinho,
  checkout, e-mails de pedido).
- **SEO**: título, meta descrição e texto alternativo das fotos, idioma por
  idioma, com contadores de caracteres.
- **Importar**: usa-se apenas uma vez, quando se vem do WPML, Polylang ou outro
  plugin (ponto 7).
- **Configurações**: provedor de tradução, chave API, glossário, seletor.

**Regra básica:** a cópia traduzida nasce **em rascunho**. O plugin nunca publica
nada sozinho: publica-se quando a página é revisada.

## 4. Traduzir uma página

- Pela aba **Traduzir** para tudo de uma vez (o trabalho avança em blocos:
  você pode até fechar a página, e ele retoma quando você volta).
- Com "Criar cópia" em uma página individual, depois escreve-se a tradução
  no editor normal: abaixo do original há a janela do idioma traduzido,
  lado a lado, com as fotos em seus lugares.
- Manualmente, sem chave API: a tradução é escrita no editor e não custa nada.

## 5. A loja (WooCommerce)

Os produtos traduzidos são produtos reais, conectados ao original:

- **o SKU nunca é copiado** (o WooCommerce exige que seja único): é lido
  do original;
- preços e disponibilidade são mantidos alinhados; um preço escrito manualmente no
  produto traduzido não é mais alterado;
- as variações traduzidas são filhas do produto traduzido e não são duplicadas
  refazendo a tradução;
- categorias e tags de produto são traduzidas como termos reais da mesma
  taxonomia.

As etiquetas da interface ("Add to cart", "Availability") são texto do
WooCommerce, não do conteúdo: traduzem-se com o arquivo de idioma italiano do
WordPress/WooCommerce, não com o mee-lang.

## 6. A verificação após a importação ("Corrigir assim" / "Deixar como está")

Após uma importação, o mee-lang relê os grupos de tradução e mostra o que está errado.
Cada problema tem **uma frase que explica o porquê** e duas escolhas: "Corrigir assim"
e "Deixar como está". Enquanto não se escolhe, nada é alterado.

Os quatro casos:

1. **Grupo errado**: "Existem páginas no grupo errado; convém movê-las.
   Quer que eu corrija?" — típico da importação, quando uma página "Reservieren" acaba
   anexada à Home em vez de "Reservar".
2. **Idioma ausente**: "No grupo de … falta um idioma que os outros grupos
   têm. Quer que eu corrija?"
3. **Página não traduzida**: "A página … parece não estar traduzida: mostra o idioma
   errado. Quer que eu corrija?"
4. **Página com dois idiomas**: "A página … contém mais de um idioma (…): o Google pede
   apenas um idioma por página. Convém separá-la em uma página por idioma." Aqui o
   botão é "Criar uma página por idioma" e as páginas nascem em rascunho.

"Corrigir assim" reescreve as conexões entre as páginas (ou cria os rascunhos, no quarto
caso). Não apaga o original e não publica nada.

## 7. Importar do WPML, Polylang e outros

**O primeiro passo é sempre Importar.** Se ainda não houver nenhum idioma de tradução, cada aba avisa no topo, com o botão que leva até aqui: primeiro importa-se, depois traduz-se e corrige-se.

**O plugin antigo NÃO é desligado antes.** O WPML (ou Polylang...) permanece LIGADO,
instala-se e ativa-se o mee-lang, pressiona-se **Importar** e aguarda-se a barra.
Ao final da importação, o mee-lang desliga o WPML sozinho e liga seu próprio seletor. Se o WPML for desligado manualmente antes da importação, as páginas ainda não têm o idioma do mee-lang e o site mostra todos os idiomas juntos (aconteceu em breedartstudios.net em 05/11/2026).

Na aba **Importar**, o mee-lang reconhece os plugins presentes e mostra
"Vamos ver o que seria importado": número de grupos, páginas, termos e idiomas, **antes**
de escrever qualquer coisa.

- Podem ser importados: WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus,
  Bogo, Falang, Sublanguage, MultilingualPress e os arquivos exportados pelo Weglot
  (CSV/XLIFF).
- O mee-lang **adota** as páginas já traduzidas, não as recria: escreve apenas seus três
  metadados. As fontes nunca são apagadas.
- Ao final da importação, o plugin antigo **desliga-se sozinho** (não é desinstalado).
- Se algo der errado, **"Anular importação"** coloca as coisas como estavam e
  religa o plugin antigo.
- "Parar importação" interrompe o trabalho pela metade.

## 8. SEO por idioma
- Cada idioma tem seu endereço e suas tags hreflang, **apenas para os idiomas que
  realmente existem** (sem tags fantasmas).
- A aba **SEO** guarda título, meta descrição e alt das fotos por idioma, com
  contador de caracteres; com um plugin de SEO já ativo mee-lang passa seus
  textos, sem colocar uma segunda meta descrição na mesma página.
- Dados estruturados (JSON-LD) para dizer ao Google e aos assistentes de IA qual página é
  a tradução de qual.

## 9. Perguntas Frequentes

**Precisa de assinatura?** Não para dois idiomas. Os outros idiomas exigem o
componente mee-lang Pro (um site, licença vitalícia). A chave do provedor de
tradução é do cliente ou se traduz manualmente.

**Se eu desinstalar perco as traduções?** Não: são páginas WordPress normais.
Desinstalando apaga-se as configurações e a chave; a tabela de memória de
tradução permanece.

**O plugin publica sozinho?** Nunca.

**O que não faz (ainda)?** Textos que estão dentro de temas e plugins (o "gettext")
são cobertos apenas para WooCommerce, e alguns conteúdos de page builder muito
particulares podem exigir tradução manual. Se uma página abrir no idioma errado, o
ponto 6 a sinaliza em vez de deixá-la passar.