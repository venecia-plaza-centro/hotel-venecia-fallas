# Web de eventos (eventos.hotelvenecia.com)

Página estática (HTML + `img/` + `fonts/`). **No se publica con Vercel**: se sube por ZIP al hosting de Hostinger del hotel, a la carpeta `public_html/eventos`.

- Vista previa local: `python3 -m http.server 4322 --directory eventos-web` y abrir http://localhost:4322/
- Estado: **visible en Google** (sin `noindex`, con `sitemap.xml` y `robots.txt`). Para volver a ocultarla: `<meta name="robots" content="noindex">` en `index.html` y regenerar. Si se añade un idioma o una página, actualizar `sitemap.xml`.
- **Idiomas:** solo se edita `index.html` (español). Después se ejecuta `python3 scripts/eventos-idiomas.py`, que regenera `en/`, `it/`, `fr/` y `de/` (no editarlas a mano). Si cambia o se añade un texto en español, hay que actualizar sus traducciones en ese script; si falta alguna, el script se para y dice cuál (un texto **nuevo** no lo detecta: añadirlo siempre al script).
- Para publicar un cambio: crear un ZIP con el contenido de esta carpeta (incluido `.htaccess`, sin `LEEME.md`) y extraerlo en `public_html/eventos` de Hostinger.
- **Catering oculto** (16/12/2026, el hotel no lo vende): la opción del cuestionario lleva `class="hide"`, y sin ella tampoco aparece la pregunta «Catering: ¿qué tipo?». Para recuperarlo, quitar esa clase en `index.html` y regenerar los idiomas.
- **Formulario de colaboraciones:** lo envía `enviar.php` (en Hostinger) a eventos@hotelvenecia.com mediante Resend. Necesita el fichero `eventos-clave.php`, con una clave de Resend de solo envío, en la carpeta que contiene `public_html` (fuera de la web; no va en el ZIP ni en el repositorio). Para comprobar que está preparado: https://eventos.hotelvenecia.com/enviar.php debe responder `{"listo":true,...}`; si no, lo que salga en `false` es lo que falla. Topes: 3 envíos por hora por persona y 20 al día. La vista previa local no ejecuta PHP.
- **Eventos con fecha:** cada tarjeta de «Próximos eventos» lleva `data-fin="AAAA-MM-DD"` (su último día) y desaparece sola al día siguiente, también del cuestionario. Las tarjetas sin `data-fin` (como «Organiza tu evento con nosotros») se quedan siempre. **Al añadir un evento con fecha, ponerle `data-fin`.**
- **No borrar `googleafee6ea44d29979a.html`**: es la verificación de propiedad en Google Search Console.
