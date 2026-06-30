<?php

$pattern = '/^([ACEHJLMOPRSWXY][A-CEGHJ-NPR-TW-Z]|B[A-CEHJ-NPR-TW-Z]|G[ACEGHJ-NPR-TW-Z]|[KT][A-CEGHJ-MPR-TW-Z]|N[A-CEGHJL-NPR-SW-Z]|Z[A-CEGHJ-NPR-TW-Y])[0-9]{6}[A-D]$/';

foreach (['AB123456C', 'JL123456C', 'WM123456D', 'GH901234D', 'EF345678B', 'CD789012A', 'IJ567890C', 'NC123456B'] as $nino) {
    echo $nino . ': ' . (preg_match($pattern, $nino) ? 'OK' : 'FAIL') . PHP_EOL;
}
