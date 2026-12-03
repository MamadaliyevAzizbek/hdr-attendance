<?php

return [
    /** face-api.js FaceRecognitionNet: kichikroq = qattiqroq moslik (odatda 0.45–0.6 oralig'i) */
    'match_threshold' => (float) env('FACE_MATCH_THRESHOLD', 0.52),
    /** Bir xil hodimni qayta skanerlash oralig'i (soniya) */
    'debounce_seconds' => (int) env('FACE_DEBOUNCE_SECONDS', 5),
];
