<?php

return [
    /**
     * Ish boshlanishidan keyin shu daqiqagacha kelganlar kechikmagan hisoblanadi
     * (jadvalda kechikish 0, oylik yig‘indida ham).
     */
    'late_grace_minutes' => (int) env('LATE_GRACE_MINUTES', 10),
];
