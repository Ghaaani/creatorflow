<?php

namespace App\Support\Demo;

/**
 * Phase 2 prototype data.
 *
 * Realistic (fictional) Moroccan businesses across seven categories, their
 * products and three generated proposals each. Used only by the static
 * prototype screens; replaced by Eloquent models in Phase 3 and by real
 * generation in Phases 4–5.
 *
 * Proposal text is written as the AI layer is expected to return it:
 * prices are never part of generated text, they come from product data
 * and are placed by the template.
 */
class DemoData
{
    /** The signed-in demo account's business. */
    public const ACCOUNT_BUSINESS = 'perfume';

    public static function user(): array
    {
        return [
            'name' => 'سلمى بنعلي',
            'name_latin' => 'Salma Benali',
            'email' => 'salma@example.org', // fictional demo address
            'initials' => 'SB',
            'credits' => 7,
            'credits_total' => 10,
            'plan' => 'free',
        ];
    }

    public static function businesses(): array
    {
        return [
            'perfume' => [
                'category' => 'perfume',
                'name' => ['ar' => 'دار المسك', 'latin' => 'Dar Al Misk'],
                'initials' => ['ar' => 'م', 'latin' => 'DM'],
                'city' => ['ar' => 'مراكش', 'fr' => 'Marrakech', 'en' => 'Marrakesh'],
                'phone' => '+212 0 00 00 00 00',
                'instagram' => '@daralmisk.ma',
                'tone' => 'elegant',
                'palette' => ['primary' => '#4A1F2E', 'accent' => '#C9A45C', 'bg' => '#F5EFE6', 'ink' => '#221A1C'],
                'description' => [
                    'ar' => 'محل عطور ومستحضرات تجميل طبيعية في قلب مراكش: عطور شرقية، زيت الأركان ومنتجات الحمام التقليدي.',
                    'fr' => 'Boutique de parfums et de cosmétiques naturels au cœur de Marrakech : parfums orientaux, huile d’argan et soins du hammam.',
                    'en' => 'Perfume and natural cosmetics shop in the heart of Marrakesh: oriental fragrances, argan oil and hammam care.',
                ],
            ],
            'fashion' => [
                'category' => 'fashion',
                'name' => ['ar' => 'دار لينا', 'latin' => 'Maison Lina'],
                'initials' => ['ar' => 'ل', 'latin' => 'ML'],
                'city' => ['ar' => 'الدار البيضاء', 'fr' => 'Casablanca', 'en' => 'Casablanca'],
                'phone' => '+212 0 00 00 00 00',
                'instagram' => '@maisonlina.casa',
                'tone' => 'elegant',
                'palette' => ['primary' => '#7A3B2E', 'accent' => '#E2BE96', 'bg' => '#F7F1EB', 'ink' => '#2A1E1A'],
            ],
            'cafe' => [
                'category' => 'restaurant',
                'name' => ['ar' => 'مقهى الزليج', 'latin' => 'Café Zellige'],
                'initials' => ['ar' => 'ز', 'latin' => 'CZ'],
                'city' => ['ar' => 'الرباط', 'fr' => 'Rabat', 'en' => 'Rabat'],
                'phone' => '+212 0 00 00 00 00',
                'instagram' => '@cafezellige',
                'tone' => 'friendly',
                'palette' => ['primary' => '#1F5F5B', 'accent' => '#E9B44C', 'bg' => '#F6EFE3', 'ink' => '#1E2A28'],
            ],
            'realestate' => [
                'category' => 'realestate',
                'name' => ['ar' => 'أطلس للعقار', 'latin' => 'Atlas Immobilier'],
                'initials' => ['ar' => 'أ', 'latin' => 'AI'],
                'city' => ['ar' => 'طنجة', 'fr' => 'Tanger', 'en' => 'Tangier'],
                'phone' => '+212 0 00 00 00 00',
                'instagram' => '@atlas.immobilier',
                'tone' => 'professional',
                'palette' => ['primary' => '#0F3B5F', 'accent' => '#D9A441', 'bg' => '#F3F5F7', 'ink' => '#14212E'],
            ],
            'services' => [
                'category' => 'services',
                'name' => ['ar' => 'كنوز للاستشارات', 'latin' => 'Kounouz Conseil'],
                'initials' => ['ar' => 'ك', 'latin' => 'KC'],
                'city' => ['ar' => 'الدار البيضاء', 'fr' => 'Casablanca', 'en' => 'Casablanca'],
                'phone' => '+212 0 00 00 00 00',
                'instagram' => '@kounouz.conseil',
                'tone' => 'professional',
                'palette' => ['primary' => '#243B53', 'accent' => '#3EBD93', 'bg' => '#F0F4F8', 'ink' => '#102A43'],
            ],
            'education' => [
                'category' => 'education',
                'name' => ['ar' => 'أكاديميا بلوس', 'latin' => 'Academia Plus'],
                'initials' => ['ar' => 'أ', 'latin' => 'A+'],
                'city' => ['ar' => 'فاس', 'fr' => 'Fès', 'en' => 'Fez'],
                'phone' => '+212 0 00 00 00 00',
                'instagram' => '@academiaplus.fes',
                'tone' => 'friendly',
                'palette' => ['primary' => '#3949AB', 'accent' => '#FFB703', 'bg' => '#F4F5FB', 'ink' => '#1A1F3D'],
            ],
            'tech' => [
                'category' => 'electronics',
                'name' => ['ar' => 'تك زون', 'latin' => 'TechZone'],
                'initials' => ['ar' => 'ت', 'latin' => 'TZ'],
                'city' => ['ar' => 'أكادير', 'fr' => 'Agadir', 'en' => 'Agadir'],
                'phone' => '+212 0 00 00 00 00',
                'instagram' => '@techzone.agadir',
                'tone' => 'modern',
                'palette' => ['primary' => '#111827', 'accent' => '#FACC15', 'bg' => '#F3F4F6', 'ink' => '#111827'],
            ],
        ];
    }

    /** Products of the signed-in demo business (Dar Al Misk). */
    public static function products(): array
    {
        return [
            1 => [
                'id' => 1, 'image' => 'perfume-amber.jpg', 'price' => 450, 'is_service' => false, 'posts' => 3,
                'name' => ['ar' => 'عطر العود الملكي', 'fr' => 'Oud Royal', 'en' => 'Royal Oud'],
                'description' => [
                    'ar' => 'ماء عطر 100 مل بنوتات العود والعنبر والفانيلا.',
                    'fr' => 'Eau de parfum 100 ml aux notes d’oud, d’ambre et de vanille.',
                    'en' => '100 ml eau de parfum with notes of oud, amber and vanilla.',
                ],
                'features' => [
                    'ar' => ['100 مل', 'ماء عطر', 'عود، عنبر، فانيلا', 'ثبات طويل'],
                    'fr' => ['100 ml', 'Eau de parfum', 'Oud, ambre, vanille', 'Longue tenue'],
                    'en' => ['100 ml', 'Eau de parfum', 'Oud, amber, vanilla', 'Long-lasting'],
                ],
                'gallery' => ['perfume-amber.jpg', 'perfume-collection.jpg'],
            ],
            2 => [
                'id' => 2, 'image' => 'cosmetics-natural-oils.jpg', 'price' => 320, 'is_service' => false, 'posts' => 2,
                'name' => ['ar' => 'صندوق الأركان والورد', 'fr' => 'Coffret Argan & Rose', 'en' => 'Argan & Rose Gift Box'],
                'description' => [
                    'ar' => 'زيت الأركان الطبيعي وماء الورد في علبة هدية.',
                    'fr' => 'Huile d’argan naturelle et eau de rose dans un coffret cadeau.',
                    'en' => 'Natural argan oil and rose water in a gift box.',
                ],
                'features' => ['ar' => ['زيت الأركان 50 مل', 'ماء الورد 100 مل'], 'fr' => ['Huile d’argan 50 ml', 'Eau de rose 100 ml'], 'en' => ['Argan oil 50 ml', 'Rose water 100 ml']],
                'gallery' => ['cosmetics-natural-oils.jpg'],
            ],
            3 => [
                'id' => 3, 'image' => 'perfume-collection.jpg', 'price' => 280, 'is_service' => false, 'posts' => 1,
                'name' => ['ar' => 'مجموعة المسك الأبيض', 'fr' => 'Collection Musc Blanc', 'en' => 'White Musk Collection'],
                'description' => [
                    'ar' => 'ثلاث عطور خفيفة بالمسك الأبيض، 30 مل لكل واحد.',
                    'fr' => 'Trois parfums légers au musc blanc, 30 ml chacun.',
                    'en' => 'Three light white-musk fragrances, 30 ml each.',
                ],
                'features' => ['ar' => ['3 × 30 مل'], 'fr' => ['3 × 30 ml'], 'en' => ['3 × 30 ml']],
                'gallery' => ['perfume-collection.jpg'],
            ],
            4 => [
                'id' => 4, 'image' => 'cosmetics-cream.jpg', 'price' => 150, 'is_service' => false, 'posts' => 0,
                'name' => ['ar' => 'كريم مرطب بالأركان', 'fr' => 'Crème hydratante à l’argan', 'en' => 'Argan Moisturising Cream'],
                'description' => [
                    'ar' => 'كريم يومي للوجه واليدين بزيت الأركان.',
                    'fr' => 'Crème quotidienne visage et mains à l’huile d’argan.',
                    'en' => 'Daily face and hand cream with argan oil.',
                ],
                'features' => ['ar' => ['75 مل'], 'fr' => ['75 ml'], 'en' => ['75 ml']],
                'gallery' => ['cosmetics-cream.jpg'],
            ],
            5 => [
                'id' => 5, 'image' => 'cosmetics-care-set.jpg', 'price' => 390, 'is_service' => false, 'posts' => 0,
                'name' => ['ar' => 'طقم عناية الحمام', 'fr' => 'Rituel Hammam', 'en' => 'Hammam Ritual Set'],
                'description' => [
                    'ar' => 'طقم عناية كامل للجسم مستوحى من الحمام المغربي.',
                    'fr' => 'Set de soins complet pour le corps inspiré du hammam marocain.',
                    'en' => 'Complete body-care set inspired by the Moroccan hammam.',
                ],
                'features' => ['ar' => ['3 منتجات'], 'fr' => ['3 produits'], 'en' => ['3 products']],
                'gallery' => ['cosmetics-care-set.jpg'],
            ],
        ];
    }

    /**
     * Three proposals per business. Each uses a different layout family,
     * product placement and type hierarchy (Phase 5 enforces this rule
     * in DirectionSelector; the demo data follows it by hand).
     */
    public static function proposalSets(): array
    {
        return [
            'perfume' => [
                'project' => [
                    'product' => ['ar' => 'عطر العود الملكي', 'fr' => 'Oud Royal', 'en' => 'Royal Oud'],
                    'content_type' => 'new_product', 'objective' => 'introduce', 'audience' => 'women_men',
                    'platform' => 'instagram', 'format' => 'portrait', 'lang' => 'ary', 'tone' => 'elegant',
                ],
                'price' => 450, 'image' => 'perfume-amber.jpg',
                'proposals' => [
                    [
                        'layout' => 'framed_editorial', 'direction' => 'elegant',
                        'headline' => 'عطر العود الملكي',
                        'sub' => 'ريحة دافية وفخمة كتبقى معاك النهار كامل',
                        'cta' => 'صيفط لينا ميساج',
                        'caption' => "اكتشفو عطر العود الملكي من دار المسك ✨\nريحة دافية وفخمة بنوتات العود والعنبر والفانيلا، كتبقى معاك من الصباح حتى لليل.\n📍 متوفر فالمحل ديالنا بمراكش\nصيفطو لينا ميساج باش تطلبو.",
                        'hashtags' => ['#دار_المسك', '#عطور', '#العود', '#مراكش'],
                    ],
                    [
                        'layout' => 'full_bleed', 'direction' => 'bold',
                        'tag' => 'جديد',
                        'headline' => 'الفخامة كتبدا من ريحتك',
                        'sub' => 'العود الملكي · ماء عطر 100 مل',
                        'cta' => 'اطلب دابا',
                        'caption' => "الفخامة كتبدا من ريحتك 🖤\nالعود الملكي، ماء عطر 100 مل بنوتات العود والعنبر والفانيلا. اختيار زوين ليك ولا هدية لشي حد عزيز عليك.\nاطلبو دابا فالخاص.",
                        'hashtags' => ['#دار_المسك', '#عطر', '#هدية', '#المغرب'],
                    ],
                    [
                        'layout' => 'minimal', 'direction' => 'minimal',
                        'kicker' => 'دار المسك · مراكش',
                        'headline' => 'بساطة <b>وفخامة</b> فقنينة وحدة',
                        'sub' => 'عود، عنبر وفانيلا',
                        'cta' => 'اكتشفو المزيد',
                        'caption' => "بساطة وفخامة فقنينة وحدة 🤍\nالعود الملكي من دار المسك: عود، عنبر وفانيلا.\nمرحبا بكم فالمحل ديالنا بمراكش.",
                        'hashtags' => ['#دار_المسك', '#العود_الملكي', '#عطور_مغربية'],
                    ],
                ],
            ],

            'cafe' => [
                'project' => [
                    'product' => ['ar' => 'كسكس بسبع خضاري', 'fr' => 'Couscous aux sept légumes', 'en' => 'Seven-vegetable couscous'],
                    'content_type' => 'promotion', 'objective' => 'sales', 'audience' => 'families',
                    'platform' => 'facebook', 'format' => 'portrait', 'lang' => 'fr', 'tone' => 'friendly',
                ],
                'price' => 70, 'image' => 'food-tagine.jpg',
                'proposals' => [
                    [
                        'layout' => 'hero_center', 'direction' => 'warm',
                        'headline' => 'Le couscous du vendredi',
                        'sub' => 'Aux sept légumes, fait maison chaque vendredi',
                        'cta' => 'Réservez votre table',
                        'caption' => "Le vendredi, au Café Zellige, c’est couscous ! 🍲\nNotre couscous aux sept légumes est fait maison, servi chaque vendredi midi.\n📍 Rabat — réservation par message ou au 05 37 70 41 12.",
                        'hashtags' => ['#CaféZellige', '#Couscous', '#Rabat', '#FaitMaison'],
                    ],
                    [
                        'layout' => 'split', 'direction' => 'modern',
                        'tag' => 'Chaque vendredi',
                        'headline' => 'C’est vendredi, c’est couscous !',
                        'sub' => 'Sept légumes, semoule fine, fait maison.',
                        'cta' => 'Réserver',
                        'caption' => "C’est vendredi, c’est couscous ! 🙌\nSept légumes, semoule fine, et tout est fait maison.\nVenez en famille ou entre amis, on vous garde une table.",
                        'hashtags' => ['#CaféZellige', '#VendrediCouscous', '#Rabat'],
                    ],
                    [
                        'layout' => 'floating_card', 'direction' => 'fresh',
                        'headline' => 'Le goût de la maison',
                        'sub' => 'Servi chaque vendredi midi au Café Zellige',
                        'cta' => 'On vous attend !',
                        'caption' => "Le goût de la maison, comme on l’aime ❤️\nNotre couscous aux sept légumes vous attend chaque vendredi midi.\nÀ très vite au Café Zellige !",
                        'hashtags' => ['#CaféZellige', '#CuisineMarocaine', '#Rabat'],
                    ],
                ],
            ],

            'fashion' => [
                'project' => [
                    'product' => ['ar' => 'حقيبة كاميل الجلدية', 'fr' => 'Sac Camel en cuir', 'en' => 'Camel leather bag'],
                    'content_type' => 'new_product', 'objective' => 'introduce', 'audience' => 'women',
                    'platform' => 'instagram', 'format' => 'portrait', 'lang' => 'ar', 'tone' => 'elegant',
                ],
                'price' => 590, 'image' => 'fashion-bag-camel.jpg',
                'proposals' => [
                    [
                        'layout' => 'split', 'direction' => 'elegant',
                        'tag' => 'وصل حديثاً',
                        'headline' => 'حقيبة كاميل الجلدية',
                        'sub' => 'تصميم أنيق يرافقكِ في كل إطلالة',
                        'cta' => 'اطلبيها الآن',
                        'caption' => "وصلت حقيبة كاميل الجلدية إلى دار لينا 🤎\nتصميم أنيق وعملي يرافقكِ من الصباح إلى المساء.\nمتوفرة الآن في متجرنا بالدار البيضاء أو عبر الرسائل.",
                        'hashtags' => ['#دار_لينا', '#حقائب', '#موضة', '#الدار_البيضاء'],
                    ],
                    [
                        'layout' => 'floating_card', 'direction' => 'bold',
                        'headline' => 'إطلالتكِ تبدأ من هنا',
                        'sub' => 'حقيبة جلدية بلون الكاميل الدافئ',
                        'cta' => 'تسوّقي الآن',
                        'caption' => "إطلالتكِ تبدأ من هنا ✨\nحقيبة كاميل الجلدية بلونها الدافئ تناسب كل الأوقات.\nراسلينا للطلب.",
                        'hashtags' => ['#دار_لينا', '#إطلالة', '#أناقة'],
                    ],
                    [
                        'layout' => 'framed_editorial', 'direction' => 'warm',
                        'headline' => 'أناقة يومية بلمسة جلدية',
                        'sub' => 'مجموعة الخريف من دار لينا',
                        'cta' => 'اكتشفي المجموعة',
                        'caption' => "أناقة يومية بلمسة جلدية 🍂\nاكتشفي حقيبة كاميل ضمن مجموعة الخريف من دار لينا.",
                        'hashtags' => ['#دار_لينا', '#مجموعة_الخريف'],
                    ],
                ],
            ],

            'realestate' => [
                'project' => [
                    'product' => ['ar' => 'فيلا عصرية بمسبح', 'fr' => 'Villa contemporaine avec piscine', 'en' => 'Contemporary villa with pool'],
                    'content_type' => 'promotion', 'objective' => 'customers', 'audience' => 'families',
                    'platform' => 'facebook', 'format' => 'portrait', 'lang' => 'fr', 'tone' => 'professional',
                ],
                'price' => 3200000, 'image' => 'realestate-villa.jpg',
                'proposals' => [
                    [
                        'layout' => 'full_bleed', 'direction' => 'modern',
                        'tag' => 'À vendre',
                        'headline' => 'Villa contemporaine avec piscine',
                        'sub' => 'Malabata, Tanger · 4 chambres · 320 m²',
                        'cta' => 'Planifier une visite',
                        'caption' => "À vendre : villa contemporaine avec piscine à Malabata, Tanger 🏡\n4 chambres, 320 m² habitables, terrasse avec vue.\nContactez Atlas Immobilier pour organiser une visite.",
                        'hashtags' => ['#AtlasImmobilier', '#Tanger', '#Villa', '#Immobilier'],
                    ],
                    [
                        'layout' => 'split', 'direction' => 'elegant',
                        'tag' => 'Exclusivité',
                        'headline' => 'Vivre face à la lumière',
                        'sub' => 'Villa de 320 m² avec piscine à Malabata.',
                        'cta' => 'Demander la fiche',
                        'caption' => "Vivre face à la lumière ☀️\nVilla de 320 m² avec piscine, en exclusivité chez Atlas Immobilier.\nDemandez la fiche complète par message.",
                        'hashtags' => ['#AtlasImmobilier', '#Exclusivité', '#Tanger'],
                    ],
                    [
                        'layout' => 'minimal', 'direction' => 'minimal',
                        'kicker' => 'Atlas Immobilier',
                        'headline' => 'Votre <b>prochaine</b> adresse à Tanger',
                        'sub' => '4 chambres · piscine · 320 m²',
                        'cta' => 'Nous contacter',
                        'caption' => "Votre prochaine adresse à Tanger ?\nVilla avec piscine, 4 chambres, 320 m².\nAtlas Immobilier vous accompagne.",
                        'hashtags' => ['#AtlasImmobilier', '#Tanger'],
                    ],
                ],
            ],

            'services' => [
                'project' => [
                    'product' => ['ar' => 'إنشاء الشركات', 'fr' => 'Création d’entreprise', 'en' => 'Company formation'],
                    'content_type' => 'business_intro', 'objective' => 'customers', 'audience' => 'general',
                    'platform' => 'facebook', 'format' => 'portrait', 'lang' => 'fr', 'tone' => 'professional',
                ],
                'price' => 2500, 'price_prefix' => ['fr' => 'dès', 'ar' => 'ابتداءً من'], 'image' => 'services-office.jpg',
                'proposals' => [
                    [
                        'layout' => 'split', 'direction' => 'modern',
                        'tag' => 'Accompagnement',
                        'headline' => 'Créez votre entreprise sereinement',
                        'sub' => 'Statuts, immatriculation et démarches : on s’en occupe.',
                        'cta' => 'Prendre rendez-vous',
                        'caption' => "Vous lancez votre activité ? 💼\nKounouz Conseil s’occupe des statuts, de l’immatriculation et des démarches administratives.\nPrenez rendez-vous à notre cabinet de Casablanca.",
                        'hashtags' => ['#KounouzConseil', '#CréationEntreprise', '#Casablanca'],
                    ],
                    [
                        'layout' => 'minimal', 'direction' => 'minimal',
                        'kicker' => 'Kounouz Conseil',
                        'headline' => 'Votre projet, <b>nos</b> démarches',
                        'sub' => 'Création d’entreprise clé en main',
                        'cta' => 'Parlons-en',
                        'caption' => "Votre projet, nos démarches.\nCréation d’entreprise clé en main à Casablanca.",
                        'hashtags' => ['#KounouzConseil', '#Entrepreneuriat'],
                    ],
                    [
                        'layout' => 'hero_center', 'direction' => 'fresh',
                        'headline' => 'Lancez-vous, on gère le reste',
                        'sub' => 'Un seul interlocuteur pour toutes vos formalités',
                        'cta' => 'Appelez-nous',
                        'caption' => "Lancez-vous, on gère le reste 🚀\nUn seul interlocuteur pour toutes les formalités de création.",
                        'hashtags' => ['#KounouzConseil', '#Casablanca'],
                    ],
                ],
            ],

            'education' => [
                'project' => [
                    'product' => ['ar' => 'دورة الإنجليزية للمبتدئين', 'fr' => 'Anglais pour débutants', 'en' => 'English for beginners'],
                    'content_type' => 'seasonal', 'objective' => 'customers', 'audience' => 'youth',
                    'platform' => 'instagram', 'format' => 'portrait', 'lang' => 'ar', 'tone' => 'friendly',
                ],
                'price' => 600, 'price_suffix' => ['ar' => '/ شهرياً', 'fr' => '/ mois'], 'image' => 'education-students.jpg',
                'proposals' => [
                    [
                        'layout' => 'full_bleed', 'direction' => 'fresh',
                        'tag' => 'التسجيل مفتوح',
                        'headline' => 'تعلّم الإنجليزية بثقة',
                        'sub' => 'دورة للمبتدئين · مجموعات صغيرة · فاس',
                        'cta' => 'سجّل الآن',
                        'caption' => "التسجيل مفتوح في دورة اللغة الإنجليزية للمبتدئين 📚\nمجموعات صغيرة وأساتذة مؤهلون في أكاديميا بلوس بفاس.\nسجّل الآن عبر الرسائل.",
                        'hashtags' => ['#أكاديميا_بلوس', '#تعلم_الإنجليزية', '#فاس'],
                    ],
                    [
                        'layout' => 'split', 'direction' => 'modern',
                        'tag' => 'دخول جديد',
                        'headline' => 'خطوتك الأولى نحو الإنجليزية',
                        'sub' => 'حصص مسائية تناسب الطلبة والموظفين',
                        'cta' => 'احجز مقعدك',
                        'caption' => "خطوتك الأولى نحو الإنجليزية ✏️\nحصص مسائية تناسب الطلبة والموظفين.",
                        'hashtags' => ['#أكاديميا_بلوس', '#دورات'],
                    ],
                    [
                        'layout' => 'floating_card', 'direction' => 'bold',
                        'headline' => 'تكلّم الإنجليزية من أول شهر',
                        'sub' => 'تمارين محادثة في كل حصة',
                        'cta' => 'انضم إلينا',
                        'caption' => "تمارين محادثة في كل حصة 🗣️\nانضم إلى دورة المبتدئين في أكاديميا بلوس.",
                        'hashtags' => ['#أكاديميا_بلوس'],
                    ],
                ],
            ],

            'tech' => [
                'project' => [
                    'product' => ['ar' => 'كاسك بلا خيط', 'fr' => 'Casque sans fil', 'en' => 'Wireless headphones'],
                    'content_type' => 'offer', 'objective' => 'discount', 'audience' => 'youth',
                    'platform' => 'instagram', 'format' => 'portrait', 'lang' => 'ary', 'tone' => 'modern',
                ],
                'price' => 349, 'image' => 'tech-headphones.jpg',
                'proposals' => [
                    [
                        'layout' => 'hero_center', 'direction' => 'bold',
                        'headline' => 'الموسيقى ديالك، بلا خيوط',
                        'sub' => 'كاسك بلوتوث مريح للخدمة والسفر',
                        'cta' => 'اطلب دابا',
                        'caption' => "الموسيقى ديالك، بلا خيوط 🎧\nكاسك بلوتوث مريح، مزيان للخدمة وللسفر.\nمتوفر دابا عند تك زون فأكادير.",
                        'hashtags' => ['#تك_زون', '#أكادير', '#كاسك'],
                    ],
                    [
                        'layout' => 'floating_card', 'direction' => 'modern',
                        'headline' => 'سمع مزيان، عيش مزيان',
                        'sub' => 'متوفر فالمحل وبالتوصيل',
                        'cta' => 'صيفط ميساج',
                        'caption' => "سمع مزيان، عيش مزيان 🔊\nمتوفر فالمحل وبالتوصيل.",
                        'hashtags' => ['#تك_زون', '#إلكترونيات'],
                    ],
                    [
                        'layout' => 'minimal', 'direction' => 'minimal',
                        'kicker' => 'تك زون · أكادير',
                        'headline' => 'صوت <b>نقي</b>، تصميم بسيط',
                        'sub' => 'كاسك بلوتوث',
                        'cta' => 'شوف التفاصيل',
                        'caption' => "صوت نقي، تصميم بسيط.\nكاسك بلوتوث عند تك زون.",
                        'hashtags' => ['#تك_زون'],
                    ],
                ],
            ],
        ];
    }

    /** Past creations of the demo account (My Creations / History). */
    public static function creations(): array
    {
        return [
            ['id' => 101, 'set' => 'perfume', 'variant' => 0, 'date' => '2026-11-12', 'status' => 'ready'],
            ['id' => 102, 'set' => 'perfume', 'variant' => 1, 'date' => '2026-11-10', 'status' => 'ready', 'override' => ['image' => 'perfume-collection.jpg', 'product' => 3, 'price' => 280]],
            ['id' => 103, 'set' => 'perfume', 'variant' => 2, 'date' => '2026-11-06', 'status' => 'ready', 'override' => ['image' => 'cosmetics-natural-oils.jpg', 'product' => 2, 'price' => 320]],
            ['id' => 104, 'set' => 'perfume', 'variant' => 0, 'date' => '2026-11-02', 'status' => 'draft', 'override' => ['image' => 'cosmetics-natural-oils.jpg', 'product' => 2, 'price' => 320]],
        ];
    }

    public static function setKeys(): array
    {
        return array_keys(self::proposalSets());
    }
}
