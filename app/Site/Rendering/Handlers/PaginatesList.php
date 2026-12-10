<?php

namespace App\Site\Rendering\Handlers;

/**
 * Sayfalanan bir liste basan işleyici: `?page=N` yalnız bu işaretçiyi taşıyan işleyicilerde okunur, diğer adreslerde 404
 * olur. Dizinlenen listeler son sayfayı aşan numarayı 404 ile reddeder; sorgulu arama sonucu (`noindex`) numarayı son sayfaya çeker.
 */
interface PaginatesList {}
