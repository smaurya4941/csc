<?php

namespace App\Http\Requests\Public;

class ListSitemapRequest extends PublicListRequest
{
    protected int $maxPerPage = 100;

    protected int $defaultPerPage = 100;
}
