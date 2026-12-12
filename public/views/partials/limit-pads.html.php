<?php
// Limit pętli Startera jako rząd padów: zapalony pad = jedna wgrana pętla.
// Tylko dla oka (aria-hidden) - liczbę podaje tekst obok, który przygotowuje widok.
// Wymaga $limitUsed i $limitTotal.
?>
<span class="limit-pads" aria-hidden="true">
    <?php for ($pad = 1; $pad <= $limitTotal; $pad++): ?>
        <span class="limit-pad<?= $pad <= $limitUsed ? ' is-used' : '' ?>"></span>
    <?php endfor; ?>
</span>
