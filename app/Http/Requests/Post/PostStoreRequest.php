<?php

namespace App\Http\Requests\Post;

use App\Http\Requests\ApiFormRequest;
use App\Models\Post;
use Illuminate\Validation\Rule;

class PostStoreRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Post::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:180'],
            'body' => ['required', 'string', 'min:20', 'max:10000'],
            'status' => ['required', Rule::in(Post::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'A title is required before a post can be created.',
            'title.min' => 'The title must be at least 5 characters long.',
            'body.required' => 'The post body is required.',
            'body.min' => 'The post body must be at least 20 characters long.',
            'status.required' => 'A publishing status is required.',
            'status.in' => 'The publishing status must be one of: draft, published, archived.',
        ];
    }
}

