<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StorePropertyVideoRequest extends FormRequest
{
    /**
     * The largest video an admin may upload, in kilobytes, before the server's
     * own upload limit is taken into account.
     */
    public const int MAX_KILOBYTES = 102400;

    /**
     * The largest video this server accepts, in kilobytes: the smaller of our
     * limit and PHP's upload_max_filesize.
     */
    public static function maxKilobytes(): int
    {
        $serverLimit = intdiv(UploadedFile::getMaxFilesize(), 1024);

        return $serverLimit > 0 ? min(self::MAX_KILOBYTES, $serverLimit) : self::MAX_KILOBYTES;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:'.self::MAX_KILOBYTES],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'video.uploaded' => __('The video is larger than the server accepts (:size MB).', ['size' => intdiv(self::maxKilobytes(), 1024)]),
        ];
    }
}
