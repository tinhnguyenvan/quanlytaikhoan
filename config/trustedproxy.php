<?php

// IP của reverse proxy (nginx, Traefik...) đứng trước app. '*' là tin mọi proxy.
return ['proxies' => env('TRUSTED_PROXIES')];
