<?php

namespace App\Site\Forms;

/** Form belirtecinin denetim sonucu. */
enum TokenVerdict
{
    case Valid;
    case Invalid;
    case Expired;
    case TooFast;

    /** Tek kullanımlık belirteç daha önce kullanılmış. */
    case Replayed;
}
