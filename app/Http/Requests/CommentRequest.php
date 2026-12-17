<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation of a comment, shared by the website and the API.
 */
class CommentRequest extends FormRequest
{
    /**
     * An existing comment may be changed only by its author (see CommentPolicy).
     */
    public function authorize(): bool
    {
        $comment = $this->route('comment');

        return $comment === null || $this->user()->can('update', $comment);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'min:2', 'max:2000'],
        ];
    }

    /**
     * Return to the comments section, where the error is shown.
     */
    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#comments';
    }
}
