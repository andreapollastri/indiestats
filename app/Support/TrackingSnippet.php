<?php

namespace App\Support;

use App\Models\Site;

/**
 * The code a site pastes before `</body>`: the tracker script, and a pixel for browsers without JavaScript.
 */
final class TrackingSnippet
{
    public static function for(Site $site): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $key = $site->public_key;

        return '<script async src="'.$base.'/i/'.$key.'.js"></script>'."\n"
            .'<noscript><img src="'.$base.'/collect/pixel.gif?k='.$key.'&p=/" width="1" height="1" alt="" /></noscript>';
    }

    public static function scriptUrl(Site $site): string
    {
        return rtrim((string) config('app.url'), '/').'/i/'.$site->public_key.'.js';
    }
}
