<?php

namespace App\Http\Requests\Public;

class ListCategoriesRequest extends PublicListRequest
{
    protected array $booleanKeys = ['featured'];

    public function rules(): array
    {
        return parent::rules() + ['featured' => ['sometimes', 'boolean']];
    }
}
