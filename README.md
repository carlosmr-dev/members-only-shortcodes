# Members Only Shortcodes

Embed separately stored members-only content in public pages.

[Carlos Martínez Romero](https://carlosmr.com) · GPL-2.0-or-later · WordPress 6.0+ · PHP 7.4+

## Uso

Contenido privado → Añadir. Elige audiencia y publica. Copia el shortcode de la tabla, por ejemplo `[cmr_members id="123"]`. Solo el texto del elemento separado se restringe.

Instala el ZIP individual desde Plugins → Añadir plugin → Subir plugin. Para usar el código fuente, copia la carpeta del plugin en `wp-content/plugins/members-only-shortcodes/`. No requiere compilación. Prueba primero en una web aislada.

## Usage and limitations

Create a Members content item as an administrator, choose an audience and publish. Copy [cmr_members id="123"] from the list into a public page. Do not put protected text in the page itself. Only the protected item is gated. Its title, the host page, media URLs and downloads are not protected. Disable page and CDN caches for these pages, including logged-in traffic. Test integrations before use. Standard formatting and safe HTML only.

## Distribución

La versión 1.0.0 contiene el plugin y catálogos de español. El dominio de traducción es **members-only-shortcodes**. El ZIP instalable debe tener una única carpeta raíz con ese nombre y excluir los archivos de desarrollo de .distignore. Conserva los archivos de licencia y las traducciones. Consulta [readme.txt](readme.txt) para los requisitos y el historial.

## Verificación

Comprueba activación y desactivación por separado, acceso con perfiles diferentes, traducciones y comportamiento con el tema activo. Repite Plugin Check con cada versión. No utilices datos reales para los ejemplos.
