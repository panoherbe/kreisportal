<?php
/**
 * Title: Startseite: Aktuelles und Termine
 * Slug: kreisportal/start-aktuelles-termine
 * Categories: kreisportal
 * Description: Die neuesten Meldungen und die nächsten Veranstaltungen nebeneinander.
 */
?>
<!-- wp:group {"tagName":"div","className":"kp-abschnitt","layout":{"type":"default"}} -->
<div class="wp-block-group kp-abschnitt"><!-- wp:group {"className":"kp-breite kp-zweispaltig","layout":{"type":"default"}} -->
<div class="wp-block-group kp-breite kp-zweispaltig"><!-- wp:group {"tagName":"section","className":"kp-spalte","layout":{"type":"default"}} -->
<section class="wp-block-group kp-spalte"><!-- wp:heading -->
<h2 class="wp-block-heading">Aktuelles</h2>
<!-- /wp:heading -->
<!-- wp:query {"queryId":1,"query":{"perPage":3,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","inherit":false},"className":"kp-meldungsliste"} -->
<div class="wp-block-query kp-meldungsliste"><!-- wp:post-template -->
<!-- wp:post-title {"level":3,"isLink":true} /-->
<!-- wp:post-date {"format":"d.m.Y","className":"kp-meta"} /-->
<!-- wp:post-excerpt {"excerptLength":20} /-->
<!-- /wp:post-template --></div>
<!-- /wp:query -->
<!-- wp:paragraph {"className":"kp-weiter"} -->
<p class="kp-weiter"><a href="/aktuelles/">Alle Meldungen</a></p>
<!-- /wp:paragraph --></section>
<!-- /wp:group -->
<!-- wp:group {"tagName":"section","className":"kp-spalte","layout":{"type":"default"}} -->
<section class="wp-block-group kp-spalte"><!-- wp:heading -->
<h2 class="wp-block-heading">Termine</h2>
<!-- /wp:heading -->
<!-- wp:kreisportal/termine {"anzahl":3} /-->
<!-- wp:paragraph {"className":"kp-weiter"} -->
<p class="kp-weiter"><a href="/veranstaltungen/">Alle Veranstaltungen</a></p>
<!-- /wp:paragraph --></section>
<!-- /wp:group --></div>
<!-- /wp:group --></div>
<!-- /wp:group -->
