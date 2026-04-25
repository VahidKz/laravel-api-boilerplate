<?php

namespace App\Http\Requests\Post;

use App\Http\Requests\ApiFormRequest;
use App\Models\Post;
use Illuminate\Validation\Rule;

class PostUpdateRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $post = $this->route('post');

        return $post ? ($this->user()?->can('update', $post) ?? false) : false;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'min:5', 'max:180'],
            'body' => ['sometimes', 'required', 'string', 'min:20', 'max:10000'],
            'status' => ['sometimes', 'required', Rule::in(Post::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'A title is required when updating a post.',
            'body.required' => 'A post body is required when updating a post.',
            'status.in' => 'The publishing status must be one of: draft, published, archived.',
        ];
    }
}

