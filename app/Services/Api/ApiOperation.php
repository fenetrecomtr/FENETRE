<?php

namespace App\Services\Api;

use App\Http\Resources\Api\ApiResource;
use Attribute;

/**
 * Bir API denetleyici yönteminin OpenAPI açıklaması. `OpenApiBuilder` belgeyi bu özniteliklerden ve rota tablosundan
 * üretir; böylece belge kodla birlikte değişir ve `api/v1` altındaki her rota açıklamasız bırakılamaz (mimari test).
 */
#[Attribute(Attribute::TARGET_METHOD)]
final readonly class ApiOperation
{
    /**
     * @param  string  $summary  Tek cümlelik özet (İngilizce; belge makine okunur sözleşmedir).
     * @param  string  $tag  Gruplama etiketi.
     * @param  ApiScope|null  $scope  Gereken kapsam; kimlik doğrulamasız uçlarda null.
     * @param  class-string<ApiResource>|null  $response  Başarılı yanıtın kaynak sınıfı.
     * @param  bool  $list  Yanıt imleç sayfalı liste mi?
     * @param  class-string|null  $request  Girdi doğrulayan FormRequest.
     * @param  list<string>  $errors  Olası ek hata kodları (belgeleme amaçlı).
     */
    public function __construct(
        public string $summary,
        public string $tag,
        public ?ApiScope $scope = null,
        public ?string $response = null,
        public bool $list = false,
        public ?string $request = null,
        public array $errors = [],
    ) {}
}
