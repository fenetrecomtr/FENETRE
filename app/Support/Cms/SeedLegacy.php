<?php

namespace App\Support\Cms;

/**
 * Önceki tohum sürümlerinin ürettiği içeriğin parmak izleri. Yenileme komutu (`site:seed-refresh`) yalnız bunlardan biriyle
 * BİREBİR eşleşen dosyayı ve sayfayı değiştirir: editörün yüklediği görsel ya da dokunduğu sayfa hiçbir zaman eşleşmez.
 */
final class SeedLegacy
{
    /** Eski çizim üreticilerinin (koyu kapaklar, sabit renkli ekranlar, koyu durum renkli sahneler, indigo vurgu) SVG çıktılarının SHA-1 özetleri. */
    public const ART = [
        '627e798fc263e35758201df1da76f6bce1d67cd7', // cover 0
        '2cc9605e874736eda158aca642ff1694297c3977', // cover 0
        'c945e6bad1886f69ce39ad84a9af5a1bdbae6bd4', // cover 1
        '93513c71d2d66ad7d376b8ef70a1f8b7af852896', // cover 1
        '00e97cc5513c63b4fe8d6f7abb01b1229a8d70d3', // cover 2
        '7b758fb8d29dc7fa09022ea2be9127bbafa36a56', // cover 2
        'f39c1e7c2fa3d3ea9bf42387e8d5ec0d60e8e08e', // cover 3
        '9f081ccd694f566154108537887cda743c75419d', // cover 3
        'c8b4034ebd29111156b0546fc966bfec0f8f5bd3', // cover 4
        'b8647ed90ef6de5084bd092bb8abdb084a62e394', // cover 4
        'fd09dd02ed069614efe36f6449d81ab10955e810', // cover 5
        '108c0ce10085a153e254354ff0f77a5ed15c2ede', // cover 5
        'f4c34b5dcd5b073f136378be1a4d91ae02ba66d2', // screen board
        'a5f017ded565b591ccc81f005a5efcf176bc2a8b', // screen board
        '58cdb2cb76ccc37394cf4d8caf28e48360c842fc', // screen board
        'd71babbce3190370f69a87af2c731620de3ecaa1', // screen board
        '9c9da9029119fc5ad1ea5573b491b32ef6b7f0b4', // screen board
        '6df9fc0dc3a6716c76344006aba7b2e6a83ce6f3', // screen dashboard
        '289c444f3838f5c668efbce7d0f9ff2ae978aadb', // screen dashboard
        'ba2378079377d9450b600cfba42c72e17d3d88e9', // screen dashboard
        '2ae85b997ed67ba21e0a620245c7d801cc71047b', // screen detail
        'f1c06e3707c5c13c5e583cb828a189a5290e3823', // screen detail
        '0420b311cd04cfd9bcb92eb9a7e6a0e7a20663a8', // screen detail
        '8aceb5b8cc36dd72966624ca04d56cccb711c7e3', // screen portal
        '167addc780f31ed5ea39db5459d115eadef9912a', // screen portal
        '566956d691cefea45425f643793e23e598c34b21', // screen portal
        'd74de29beaa57916a1022fe6891137ea6f3b1482', // screen portal
        '639a9064a8e547885b905b516e5e8165638f68bf', // screen report
        'a3367e1e69c1bde86d691a0f057df45921c1d91c', // screen report
        'e1a342e0f76f6d24f2358d0162e7936680878d63', // screen report
        '2e6dbbf8e4cab7a48669eab640740fa800f16876', // screen table
        'e137106fa3e73844f38e4a95c7e5136ed2d91bdd', // screen table
        'c992a610fb61b1a99e32485e533232a45f1d5d21', // screen table
        // Koyu durum renkleri, sahte çağrı hapı ve yinelenen sahneler taşıyan sürüm.
        'a4ce9c3524e792580461501c3963a136186da693', // screen-dashboard
        '92450bdf7f76b3e834abf1e7f0950df7531d8b0a', // screen-table
        '8646a48b02c817f3654634f289acb0f6f8620475', // screen-board
        '54a22f71e8871c4ef06fbfb1cf9d43f93aa6f448', // screen-detail
        '70275660e8c1d22f8758608ba653e7460ffd305e', // screen-portal
        '5b3a628ad6de9c7bc843b954c678fa6b42c35196', // screen-overview
        '3772e5d145cad99dd14676e7899aeebe2cf28c1d', // cover-0
        'fdf801f156fb872ef6a91544f6e3c42054395c3a', // cover-1
        '4e7e0e11ec0070b9a4eb48bc5509c2116be16b96', // cover-3
        '874fdd9013451138779fa11e22271020e2371b58', // cover-5
        'b7204a825a8114ea64f85a3ad6fd23561c63e391', // ill-setup
        '9558b8efc622427b1bcb6f028d2a90310cc4c250', // ill-migration
        'c1ca2bdde771c5681341077824d826615c8e7596', // ill-support
        '9ed324038884fcabf5a7104e0f6101c83cf2e449', // ill-reference-retail
        '2a0c48a1fbeb55c8814a596a5cd86f5be55bafc2', // ill-reference-manufacturing
        '5e93931b854faa30cd801a35ad9a494504ac024b', // ill-reference-services
        '6bccb9a335a4d388f83683b363c7bc957288b42c', // ill-project-rollout
        'b031a20c194454617bdc44f0b2bc3ac8e59eb7e3', // share
        // İndigo vurgulu sürüm (siyah vurguya geçişten önceki token renkleri).
        '4eb4300732d23159143d31e679a49df09599ecb1', // logo
        '5b4f5f294627f187b6d8cdfa3f7dbf39c0c40bf0', // icon
        '2410c8e915effd64cf0240325d4d3c321692922a', // share
        '40b60cb719c09b06b88ef493aa53cd95145fdae5', // cover 0
        '22c218959d12578a147838e074af3f59b688c151', // cover 1
        'd97540ec650af160196ed42005f692394f51f598', // cover 2
        '0a0e08393176412eb40f4598c288852cff6c2769', // cover 3
        '30162acb25bc4a84e5aa85fdea6ba245ef6e933b', // cover 5
        '0cc9c040fb613cd8ece26464cb527b175a78ed5b', // setup
        'ef2542e35b1a2d166179520043ca6d33ffbf6e07', // migration
        '7e73953617dc44ee3e08bd13142a584215e83a10', // training
        'c999e573e582556adcec5f48fb6d8e2de72e51c2', // support
        'd716a604776d685c6f51e4aa276dca8ecd0c16a3', // company
        'fc3453572732f1ab3893bc69a9d54ec930baeeff', // reference-retail
        '644872f8238c3fd14d2703a3e93dd701e7353bff', // reference-manufacturing
        '0e0e275a4b7d1c9fffb8f761a836c954eb7e2bfb', // reference-services
        '7014fed0ceb7112c584653c9e6cc40e88a4c7ffe', // project-rollout
        '2622061b0d9224abde9f2551bfa441718e8a23da', // project-data-migration
        '40a2d1c39239817858c9a49620654613886cc1ef', // project-integration
        'a4fdddff34addf44c55f945b153f85b2044e5f82', // screen dashboard
        '34d7ca4447a810139089d7f5dbe8ab1ce1e95452', // screen table
        '687a8b0ade1ebbf38f176ae7fc1921bc3091c635', // screen board
        '93f949c32a16117cc289cbefe63e19bddfec7242', // screen detail
        'eb045ec4c11aa8e4b6b845e08e35ebeb1cf7c058', // screen portal
        'e4688a3f395200b1d853d79ec1dbc2242f8dc2db', // screen report
        '970238a7f8d41c010f6765685b162a6a49ec4058', // screen overview
    ];

    /**
     * Eski düzenle tohumlanan sayfaların `SeedFingerprint` değerleri: sayfa anahtarı => dil => parmak izleri.
     *
     * @var array<string, array<string, list<string>>>
     */
    public const PAGES = [
        'home' => [
            'tr' => ['b301154998f18e28faa659ae4748299ed7ef42a0', '4978a1a401844175e8ac0b701f1742469c7b54b2', '42b4187fb334d32833f7bf0e8010202398308068'],
            'en' => ['b854b516d6881d989f6983e338c314f4be3c5f9d', 'd79dceec65c9c5f6c5fe206b33108350a70e84a4', '1c1ac222149647f90d2bd31185c9f258b47cea2f'],
            'de' => ['d0a84788bb4632e3a1f262daee8943ea6e567594', '4f56bfa377142b6e12c0f986c8be30ffb93cf514', '293a5c4e02cc526e56c95c66ac7d19543068e514'],
            'fr' => ['16b8223c3d84d0adf2c40946de20dce7db068ce6', 'affc8a4ad7cb3b2edba96e0e15ee5034c5a68d30', 'cd418a4582010e2e53ef25bf1e1c683d6be60403'],
            'nl' => ['a233f943df036cef9a698c4f97adad49cc30de4f', '9dcc6e16b82820e78faaeae239f3ce084d5ab7c9', 'c560a1f58920ba21e763f2ed384f81dc880607c8'],
        ],
        'product_erp' => [
            'tr' => ['4933bdf1a00005d0e2a232314b7d53d14205238e', '5342320ed8d03c8852959bfe107ef75ea833d280', '4facbbab79f93b488005086eb25ecb6357773462'],
            'en' => ['3a96c4f05b42689382f5df0b1951d66e74034743', 'e63865475e21c17dfa87091980bff19db9532e1f'],
            'de' => ['b641611bf023a667b51cd0e977a5bd2d21ecc5b5', 'd20cccd49dd807ff498ca40d7fb78a6d5a237d82'],
            'fr' => ['9b9b2db5ded24feab815cf84e8035ca4517da207', '2bf8a3d77440e62b60d2ced3e7b2fe60dd17a0b1'],
            'nl' => ['1ee82d23fa25ca6a333917178a7c520098ac821b', 'd5123d078e818e65be94f67bd512f131aec26096'],
        ],
        'product_crm' => [
            'tr' => ['c6980e848a5ebe281af675c0acd61a115f385e23', 'a73a44633af91d28df504d628a8663493bb1cc97'],
            'en' => ['f25dbda7d7cf0356ca1769511cf2f7e72e645b47'],
            'de' => ['de1da8999b1e2050e986dce3d33babe919f0507b'],
            'fr' => ['a48ba039ecdec99d1e02479bd9f333e1372f0758'],
            'nl' => ['d552f80fad474a37018f2cd071d421fbba3b9a41'],
        ],
        'about' => [
            'tr' => ['17df505feb0a6199abf584d52c60818456174bba', 'a7533573030d0c32990b92a4dec9c0f18cb8ae63'],
            'en' => ['25632e3bdb684ec7a5939b235973f8c63a4ef656', '0de888c5ccacd7b1857a4c46a24de7435d300e4e'],
            'de' => ['b728645958fc4fef9657d2a1b36bf9adf5a429c4', 'd5c17ba4468d8a13d26878e4bf41efe5e776e7d6'],
            'fr' => ['71b26927967d7efb1a61debe93555ce35b170317', '16eb037e6d12fe12678abaee6788619045a2c310'],
            'nl' => ['84cbbe7f5af1dcd601b8c3c1cc6305a26e478235', '0f8985af1d5d9491e60ea33ea9ac1039ac84e1ab'],
        ],
    ];

    /** Fiyat sayfasının eski varsayılan dipnotu (vergi notunu ikinci kez söylüyordu): dil => SHA-1. */
    public const PRICING_FOOTNOTES = [
        'tr' => '1093fcec41508acf9dd12fc310a4032265c231ac',
        'en' => 'a08bebcbb2a8d4ea9929263f5f77a0423e7342f5',
        'de' => 'eece30785a327c0d75ee0c9bf656e254ffda21c3',
        'fr' => '68bbe1383178c3f04bbc89b2693f2320aa3d1d58',
        'nl' => '63ba6c99a91da72db46b35f8267a5633bf132bc4',
    ];

    /**
     * Tek paragraflık eski yasal sayfa taslaklarının `SeedFingerprint` değerleri: sayfa anahtarı => dil => parmak izi.
     *
     * @var array<string, array<string, string>>
     */
    public const LEGAL = [
        'privacy' => [
            'tr' => '39441ff76db9bc5bdf17decb05307fedbc7a3ac5',
            'en' => '9e12672c8ab47d76d50471b6a1f944a55d768eca',
            'de' => '05c150d800393635c137137a2ccf949e7fc1b192',
            'fr' => 'c69b9ceb28857baa1e291e67320e698424a5b6b9',
            'nl' => '183e20a8c34c5ba4a24b6a548a34d6e9783a7c84',
        ],
        'terms' => [
            'tr' => '25d5698ff5f99918105ad695c8f12aebc1d2e552',
            'en' => '0bb9b231eac6599beccf4d339a617f4834888516',
            'de' => 'f53a23abc8f6a1052b00801364a55e424fc72ab0',
            'fr' => '226b753243d09203bbd21d4a1b776e57641f9c47',
            'nl' => 'c483dd8814190c332da96f77da696dee348031ed',
        ],
        'cookies' => [
            'tr' => '07db4d2e3d30b1ebaef11102cfcf603801798019',
            'en' => '303fc00a2e50623c3850ae34f1824be428b3bfee',
            'de' => '867b25807329ee365d54842823d16ce4557934c3',
            'fr' => 'd8ea3035356ccec9b731361b5e594cd887d3a7a6',
            'nl' => 'bf0873d95870d9ef8db8d1a0d494e12f37b861b7',
        ],
        'kvkk' => [
            'tr' => '25cace80c8196d82b98996eb9238836d38892fac',
            'en' => 'bea6ed0509665acdfe722d661cb004936c932003',
            'de' => 'ae0de74c86778b48e8e3e7c85050266c168a8835',
            'fr' => '18f2f581ffd53083e5cb6dc33cabb3e830d835ef',
            'nl' => '57373ac3aab01a43c334c4695e8288d6f55518ab',
        ],
    ];

    /**
     * Yapılandırılmış Fransızca yasal taslağın bölünemez boşluksuz ilk yazımı: sayfa anahtarı => SHA-1. Bu hâlde duran
     * dokunulmamış sayfa da güncel taslakla yenilenir.
     */
    public const LEGAL_FR_UNSPACED = [
        'privacy' => 'c64fdba491b06fc14728b3b57af82ab8df7f94a8',
        'terms' => 'af026fe0fafbcd33dec77d8f0ceb311337fe037b',
        'cookies' => 'c8a603c04128646a5b53d84a422214bd03454fa7',
        'kvkk' => '66d8b46da1c6b155449b22c0b3975aa7f9d2c9b2',
    ];

    /** Fiyat tablosunun cümle düzeniyle yazılmış eski varsayılan başlığı: dil => SHA-1. */
    public const PRICING_TITLES = [
        'en' => 'b2348e42420e1238cf529fa076ef9f9dcf9835ea',
    ];
}
