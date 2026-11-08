# Guía de mee-lang

Para quienes instalan el plugin en su sitio WordPress. Las opciones del panel están
escritas entre comillas tal como aparecen realmente en el plugin.

## 1. Qué hace

mee-lang traduce el sitio a varios idiomas creando, para cada página, una **página
de WordPress real**: mismos contenidos, mismo editor, direcciones separadas (`/it/...`).
No es un traductor "al vuelo" que oculta el texto: lo que ven los visitantes
es una entrada real, que Google indexa y que se puede corregir a mano como cualquier
otra página.

Tres cosas que cambian respecto a los otros plugins:

- la tienda WooCommerce está incluida, incluso en el plan gratuito (sitio + un idioma);
- cada idioma tiene su propio título, descripción y alt de las fotos, con hreflang y
  datos estructurados para la búsqueda;
- después de una importación desde otro plugin, mee-lang **controla** las traducciones y
  propone las correcciones (ver el punto 6).

## 2. Instalación y primeros idiomas

1. Plugin > Añadir nuevo > Subir plugin, elegir el zip, Instalar, Activar.
2. Se abre el menú **mee-lang**. La primera pestaña es **Idiomas**.
3. En "Añadir idioma" elegir el idioma que se añadirá al del sitio y
   pulsar "Añadir idioma".

El plan gratuito cubre el idioma del sitio más uno. Con el plan de pago
(componente mee-lang Pro) se añaden los demás idiomas.

## 3. Las seis pestañas

- **Idiomas**: qué idiomas hay, cuál es el del sitio, el selector de
  idiomas (dónde mostrarlo: menú, al pie de la página, desplegable).
- **Traducir**: el trabajo. "Crea las copias de todo lo que no existe" prepara una
  copia en borrador para cada página, artículo y producto; "Haz traducir el texto por
  el proveedor elegido en los Ajustes" traduce (se necesita la clave API del cliente).
- **Tienda**: las opciones para WooCommerce (productos, variantes, categorías, carrito,
  caja, correos electrónicos de pedido).
- **SEO**: título, meta descripción y texto alternativo de las fotos, idioma por
  idioma, con los contadores de caracteres.
- **Importar**: se usa una sola vez, cuando se viene de WPML, Polylang u otro
  plugin (punto 7).
- **Ajustes**: proveedor de traducción, clave API, glosario, selector.

**Regla básica:** la copia traducida nace **en borrador**. El plugin no publica
nunca nada por sí solo: se publica cuando se ha revisado la página.

## 4. Traducir una página

- Desde la pestaña **Traducir** para todo de una vez (el trabajo avanza por bloques:
  puedes incluso cerrar la página, y se reanuda cuando vuelves).
- Con "Crea la copia" en una sola página, luego se escribe la traducción
  en el editor normal: debajo del original está la ventana del idioma traducido,
  al lado, con las fotos en su lugar.
- A mano, sin clave API: la traducción se escribe en el editor y no cuesta nada.

## 5. La tienda (WooCommerce)

Los productos traducidos son productos reales, conectados al original:

- **el SKU no se copia nunca** (WooCommerce lo quiere único): se lee
  del original;
- los precios y la disponibilidad se mantienen alineados; un precio escrito a mano en
  el producto traducido no se vuelve a tocar;
- las variantes traducidas son hijas del producto traducido y no se duplican
  al rehacer la traducción;
- las categorías y etiquetas de producto se traducen como términos reales de la misma
  taxonomía.

Las etiquetas de la interfaz ("Add to cart", "Availability") son texto de
WooCommerce, no del contenido: se traducen con el archivo de idioma italiano de
WordPress/WooCommerce, no con mee-lang.

## 6. El control después de la importación ("Corregir así" / "Dejar como está")

Después de una importación, mee-lang vuelve a leer los grupos de traducción y muestra lo que no va bien.
Cada problema tiene **una frase que explica el porqué** y dos opciones: "Corregir así"
y "Dejar como está". Mientras no se elija, no se toca nada.

Los cuatro casos:

1. **Grupo equivocado**: "Hay páginas en el grupo equivocado; conviene moverlas.
   ¿Quieres que corrija?" — típico de la importación, cuando una página "Reservieren" termina
   unida a la Home en lugar de a "Reservar".
2. **Idioma faltante**: "En el grupo de … falta un idioma que los otros grupos
   tienen. ¿Quieres que corrija?"
3. **Página no traducida**: "La página … parece no estar traducida: muestra el idioma
   equivocado. ¿Quieres que corrija?"
4. **Página con dos idiomas**: "La página … contiene más idiomas (…): Google pide
   un solo idioma por página. Conviene separarla en una página por idioma." Aquí el
   botón es "Crea una página por idioma" y las páginas nacen en borrador.

"Corregir así" reescribe los enlaces entre las páginas (o crea los borradores, en el cuarto
caso). No borra el original y no publica nada.

## 7. Importar desde WPML, Polylang y los otros

**El primer paso es siempre Importar.** Si todavía no hay ningún idioma de traducción, cada pestaña lo indica en la parte superior, con el botón que lleva aquí: primero se importa, luego se traduce y se corrige.

**El viejo plugin NO se apaga antes.** WPML (o Polylang...) permanece ENCENDIDO,
se instala y se activa mee-lang, se pulsa **Importar** y se espera a que termine la barra.
Al final de la importación mee-lang apaga WPML por sí solo y enciende su selector. Si WPML se
apaga a mano antes de la importación, las páginas no tienen todavía el idioma de mee-lang
y el sitio muestra todos los idiomas juntos (sucedió en breedartstudios.net el 5/11/2026).

En la pestaña **Importar**, mee-lang reconoce los plugins presentes y muestra
"Veamos qué importaría": número de grupos, páginas, términos e idiomas, **antes**
de escribir cualquier cosa.

- Se pueden importar: WPML, Polylang, TranslatePress, qTranslate-XT, WPGlobus,
  Bogo, Falang, Sublanguage, MultilingualPress y los archivos exportados de Weglot
  (CSV/XLIFF).
- mee-lang **adopta** las páginas ya traducidas, no las recrea: escribe solo sus tres
  meta. Las fuentes no se borran nunca.
- Al final de la importación el viejo plugin **se apaga solo** (no se desinstala).
- Si algo no va bien, **"Anular la importación"** devuelve las cosas a como estaban y
  vuelve a encender el viejo plugin.
- "Detener la importación" interrumpe el trabajo a medias.

## 8. SEO por idioma
- Cada idioma tiene su propia dirección y sus etiquetas hreflang, **solo para los idiomas que existen realmente** (nada de etiquetas fantasma).
- La pestaña **SEO** contiene el título, la meta descripción y el alt de las fotos por idioma, con el contador de caracteres; con un plugin SEO ya activo, mee-lang le pasa sus textos, sin poner una segunda meta description en la misma página.
- Structured data (JSON-LD) para indicar a Google y a los asistentes de IA qué página es la traducción de cuál.

## 9. Preguntas frecuentes

**¿Se necesita una suscripción?** No para dos idiomas. Los demás idiomas requieren el componente mee-lang Pro (un sitio, licencia de por vida). La clave del proveedor de traducción es del cliente o se traduce a mano.

**¿Si desinstalo pierdo las traducciones?** No: son páginas de WordPress normales. Al desinstalar se borran los ajustes y la clave; la tabla de la memoria de traducción permanece.

**¿El plugin publica por sí solo?** Nunca.

**¿Qué no hace (todavía)?** Los textos que están dentro de temas y plugins (el "gettext") solo están cubiertos para WooCommerce, y algunos contenidos de page builder muy particulares pueden requerir ser traducidos a mano. Si una página se abre en el idioma incorrecto, el punto 6 la señala en lugar de dejarla pasar.