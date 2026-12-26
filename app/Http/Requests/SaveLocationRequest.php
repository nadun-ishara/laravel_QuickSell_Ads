<?php

namespace App\Http\Requests;

/** Same rules as categories, for the locations table. */
class SaveLocationRequest extends SaveCategoryRequest
{
    protected string $table = 'locations';

    protected string $parameter = 'location';
}
