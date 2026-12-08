<?php

namespace App\Site\Rendering\Handlers;

/**
 * Sayfalanan bir liste basan işleyici: `?page=N` yalnız bu işaretçiyi taşıyan işleyicilerde okunur, diğer adreslerde 404
 * olur. İşleyici son sayfayı aşan numarayı kendisi 404 ile reddeder.
 */
interface PaginatesList {}
