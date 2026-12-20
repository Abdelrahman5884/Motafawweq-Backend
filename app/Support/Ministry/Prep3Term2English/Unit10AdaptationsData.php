<?php

namespace App\Support\Ministry\Prep3Term2English;

use App\Support\Ministry\Prep3Term2EnglishCatalog as C;

/**
 * Unit 10 of Egyptian MOE 3rd Preparatory Term 2 English (المنهج الجديد 2026):
 * Unit 10: Animal Adaptations — تكيف الحيوانات
 *  - e07: Vocabulary, Word Formation, Language Notes, Reading & Writing (Animal Adaptations)
 *  - e08: Complete Grammar — Reported Questions (Indirect Questions in Reported Speech)
 */
final class Unit10AdaptationsData
{
    private const UNIT_TITLE = 'Unit 10: Animal Adaptations — تكيف الحيوانات';

    /**
     * @return list<array{lesson: array<string, mixed>, exam: array<string, mixed>}>
     */
    public static function bundles(): array
    {
        return [
            self::lesson07AdaptationsVocab(),
            self::lesson08ReportedQuestions(),
        ];
    }

    /**
     * Lesson e07: Unit 10 Vocabulary, Reading & Skills — Animal Adaptations.
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson07AdaptationsVocab(): array
    {
        $contentAr = <<<'MD'
## 1. المفردات الأساسية لتكيف الحيوانات والبيئات (Key Vocabulary)
يدور محور الوحدة العاشرة حول كيفية تكيف الحيوانات (**Animal Adaptations**) للبقاء على قيد الحياة (**survive**) في بيئات طبيعية متنوعة وقاسية (**extreme environments**).

### أ) مفاهيم التكيف والبقاء والحياة البرية (Core Adaptation & Wildlife)
| الكلمة (English) | نوعها | المعنى بالعربية | مثال توضيحي |
| --- | --- | --- | --- |
| **adapt** | v. | يتكيّف / يتأقلم | Animals **adapt** to extreme weather to survive. |
| **adaptation** | n. | التكيّف / التأقلم | Thick white fur is a key **adaptation** for polar bears. |
| **adaptive** | adj. | تكيّفي / قابل للتكيف | Camouflage is an **adaptive** skill in wild nature. |
| **habitat** | n. | الموطن الطبيعي للحيوان أو النبات | The rainforest is the natural **habitat** of many monkeys. |
| **environment** | n. | البيئة المحيطة | Every creature responds to changes in its **environment**. |
| **ecosystem** | n. | النظام البيئي المتكامل | Cutting down trees harms the whole forest **ecosystem**. |
| **camouflage** | n. / v. | التمويه / يتخفّى لونيًا | Chameleons use **camouflage** to escape danger. |
| **blend in (with)** | phr. v. | يندمج / يتماهى لونيًا مع البيئة | The arctic fox can **blend in** with the winter snow. |
| **predator** | n. | حيوان مفترس (صياد) | Lions and eagles are powerful **predators**. |
| **prey** | n. | فريسة (تُطلق على المفرد والجمع) | The owl hunts its **prey** silently at night. |
| **species** | n. | فصيلة / نوع (تُطلق على المفرد والجمع) | Scientists discover new **species** every year. |
| **endangered** | adj. | مهدد بالانقراض | Sea turtles are **endangered** because of plastic pollution. |
| **extinct** | adj. | منقرض (لم يعد موجودًا) | Dinosaurs became **extinct** millions of years ago. |
| **extinction** | n. | الانقراض | We must save rare wildlife from **extinction**. |
| **survive** | v. | ينجو / يبقى على قيد الحياة | Camels can **survive** for weeks without drinking water. |
| **protect** | v. | يحمي / يصون | Thick scales **protect** reptiles from hot desert sand. |
| **wildlife** | n. | الحياة البرية (اسم لا يُعد) | National parks help conserve **wildlife**. |
| **shelter** | n. / v. | مأوى / ملجأ — يؤوي | Foxes dig burrows in the sand to find **shelter** from heat. |

### ب) البيئات والمناخ وسلوكيات البقاء (Habitats, Climate & Survival Behaviors)
| الكلمة (English) | نوعها | المعنى بالعربية | الشرح والملاحظة |
| --- | --- | --- | --- |
| **polar / arctic** | adj. | قطبي / متعلق بالقطب الشمالي | مناطق شديدة البرودة مغطاة بالجليد والثلج. |
| **desert** | n. / adj. | صحراء / صحراوي | بيئة جافة شديدة الحرارة نهارًا وباردة ليلًا. |
| **rainforest** | n. | غابة استوائية مطيرة | غابة كثيفة الأشجار غزيرة الأمطار طوال العام. |
| **wetland** | n. | أرض رطبة / مستنقع | أرض مشبعة بالماء تعيش فيها الضفادع والطيور المائية. |
| **extreme weather** | n. phr. | طقس قاسٍ / متطرف | حرارة حارقة أو عواصف ثلجية شديدة. |
| **climate** | n. | المناخ العام للمنطقة | حالة الجو السائدة على مدار سنوات طويلة. |
| **hibernate** | v. | يدخل في بيات شتوي | ينام الحيوان نومًا عميقًا طوال الشتاء لتوفير الطاقة. |
| **hibernation** | n. | البيات الشتوي | سلوك موسمي تتبعه بعض الدببة والضفادع والقنافذ. |
| **migrate** | v. | يهاجر موسميًا | ينتقل من منطقة لأخرى بحثًا عن الدفء أو الغذاء. |
| **migration** | n. | الهجرة الموسمية | رحلة الطيور السنوية هربًا من البرد القارس. |
| **nocturnal** | adj. | ليلي النشاط | حيوان ينشط ليلًا وينام نهارًا لتجنب الحرارة مثل ثعلب الفنك. |

### ج) أجزاء جسم الحيوانات ووسائل الدفاع (Body Parts & Defenses)
- **blubber** (طبقة دهن سميكة تحت الجلد): تحفظ دفء الدب القطبي والحوت والبطريق في المياه المتجمدة.
- **thick fur** (فراء كثيف): يعزل البرد الشديد عن الجسم.
- **hump** (سنام الجمل): يخزن **الدهون** لتتحول إلى طاقة عند قلة الغذاء.
- **webbed feet** (أقدام مكفّفة بأغشية): تساعد البط والبطريق والضفادع على السباحة بمهارة.
- **gills** (خياشيم): تمكّن الأسماك من استخلاص الأكسجين والتنفس تحت الماء.
- **scales** (حراشف / قشور): تغطي جسم الأسماك والزواحف وتحميها من الجفاف والجروح.
- **feathers** (ريش): يغطي الطيور؛ وريش البطريق الكثيف **waterproof feathers** يمنع وصول الماء البارد للجلد.
- **claws** (مخالب): تستخدم للصيد والتسلق وتثبيت الأقدام على الجليد.
- **beak** (منقار): يتنوع شكله حسب نوع غذاء الطائر (منقار معقوف للنسور، رفيع للطيور المغردة).
- **venom** (سم الحيوانات كالأفاعي والعقارب): وسيلة دفاع أو شلّ حركة الفريسة.

---

## 2. جدول المرادفات والمتضادات (Synonyms & Antonyms)
ترد أسئلة اختياري كثيرة في امتحان الشهادة الإعدادية على المرادف (**Synonym / same meaning**) والمضاد (**Antonym / opposite**):

| الكلمة (Word) | المرادف (Synonym) | المضاد (Antonym) | المعنى بالعربية |
| --- | --- | --- | --- |
| **adapt** | adjust / get used to | resist / refuse to change | يتكيف × يقاوم التغيير |
| **predator** | hunter | prey / victim | مفترس × فريسة |
| **rare** | uncommon / scarce | common / usual / ordinary | نادر × شائع |
| **extinct** | died out / vanished | alive / living / existing | منقرض × حيّ / موجود |
| **harsh** | severe / extreme / tough | mild / gentle / moderate | قاسٍ × معتدل / لطيف |
| **hide** | conceal / cover | appear / show / reveal | يختبئ / يخفي × يظهر |
| **protect** | defend / guard / save | harm / damage / endanger | يحمي × يؤذي / يُعرّض للخطر |
| **thick** | dense / heavy | thin / light / slim | سميك / كثيف × رقيق / خفيف |

---

## 3. البادئات واللاحقات (Prefixes & Suffixes)
| الأداة (Affix) | النوع | الوظيفة | أمثلة مقررة في الوحدة |
| --- | --- | --- | --- |
| **-ation** | Suffix | تحوّل الفعل إلى اسم | `adapt -> adaptation` \| `hibernate -> hibernation` \| `migrate -> migration` |
| **-ive** | Suffix | تكوّن صفة من الفعل | `adapt -> adaptive` \| `protect -> protective` \| `act -> active` |
| **-al** | Suffix | تكوّن صفة (وأحيانًا اسمًا) | `season -> seasonal` \| `nature -> natural` \| `survive -> survival` |
| **-er** | Suffix | تكوّن اسم الفاعل (الشخص/الحيوان) | `hunt -> hunter` \| `swim -> swimmer` \| `dive -> diver` |
| **en-** | Prefix | تحوّل الاسم إلى فعل بمعنى «يُدخل في» | `danger -> endanger` -> الصفة **endangered** (مهدد بالانقراض) |
| **un-** | Prefix | تعطي عكس الصفة | `common -> uncommon` \| `safe -> unsafe` \| `usual -> unusual` |
| **dis-** | Prefix | تعطي عكس الفعل أو الاسم | `appear -> disappear` \| `advantage -> disadvantage` |
| **bio-** | Prefix | تعني «الحياة / الكائنات الحية» | `biology` (علم الأحياء) \| `biodiversity` (التنوع البيولوجي) |

---

## 4. ملاحظات وفروق لغوية هامة للامتحان (Important Language Notes)
1. **الفرق بين `adapt to` و `adopt` (فخ امتحاني شهير جدًا!):**
   - **`adapt to + noun / V-ing`** = يتكيّف مع: *Polar bears **adapt to** living in freezing temperatures.*
   - **`adopt + noun`** = يتبنّى (طفلاً أو فكرة أو خطة): *The school decided to **adopt** a new green policy.*
2. **الفرق بين `desert` و `dessert`:**
   - **`desert`** (حرف `s` واحد) = صحراء: *Camels are well suited to the **desert**.*
   - **`dessert`** (حرفا `ss`) = الحلوى التي تؤكل بعد الوجبة: *We had fruit salad for **dessert**.*
3. **الفرق بين `weather` و `climate`:**
   - **`weather`** = حالة الطقس لفترة قصيرة (يوم أو أسبوع): *The **weather** today is windy and cold.*
   - **`climate`** = المناخ العام السائد لمنطقة على مدى سنوات طويلة: *Egypt has a warm, sunny **climate**.*
4. **حرف الجر مع `protect`:**
   - **`protect + مفعول + from / against + الخطر`**: *Thick fur **protects** the bear **from / against** the freezing cold.*
5. **العبارة الاصطلاحية `die out`:**
   - **`die out` = `become extinct`** (ينقرض ويختفي تمامًا): *If we destroy wetlands, many bird species will **die out**.*
6. **العبارة الاصطلاحية `blend in with`:**
   - **`blend in with`** = يندمج لونيًا مع محيطه بحيث يصعب رؤيته: *A chameleon changes its color to **blend in with** tree leaves.*

---

## 5. ملخص نصوص القراءة: أشهر أمثلة تكيف الحيوانات (Famous Animal Adaptations)
تنقسم التكيفات إلى **تكيف تركيبي (Physical/Structural Adaptation)** في شكل الجسم وأعضائه، و**تكيف سلوكي (Behavioral Adaptation)** في تصرفات الحيوان مثل الهجرة والبيات الشتوي والنشاط الليلي:

1. **الدب القطبي (Polar Bear):**
   - يمتلك فراءً أبيض كثيفًا (**thick white fur**) للتمويه وسط الثلج وعزل البرودة، وطبقة سميكة من الدهن تحت الجلد (**blubber**) تحفظ دفء جسمه، مع أقدام عريضة ومخالب قوية للمشي على الجليد والسباحة.
2. **البطريق (Penguin):**
   - يعيش في القطب الجنوبي المتجمد؛ ويتبع تكيفًا سلوكيًا ذكيًا هو **التجمع المتلاصق (`huddle together`)** في مجموعات ضخمة لمقاومة الرياح الجليدية، كما يغطي جسمه ريش كثيف مقاوم للماء (**waterproof feathers**) وطبقة **blubber**، ويستخدم أقدامه المكفّفة وزعانفه في السباحة.
3. **الثعلب القطبي (Arctic Fox):**
   - يشتهر بظاهرة **تغيّر لون الفراء موسميًا (`seasonal fur color change`)**: يصبح أبيض ناصعًا في الشتاء ليندمج مع الثلج، ويتحول إلى البني أو الرمادي في الصيف ليندمج مع الصخور والأعشاب، كما أن أذنيه صغيرتان لتقليل فقدان الحرارة.
4. **الجمل (Camel — Ship of the Desert):**
   - يخزن الدهون في **السنام (`fat-storing hump`)** ليحصل منها على الطاقة والماء الأيضي عند الجفاف (فخ شائع: السنام يخزن دهونًا لا ماءً مباشرًا!)، ويمتلك **أقدامًا عريضة مبطّنة (`wide padded feet`)** تمنعه من الغوص في الرمال الساخنة، و**رموشًا طويلة (`long eyelashes`)** تحمي عينيه من العواصف الرملية.
5. **الحرباء (Chameleon):**
   - بطلة **التمويه (`camouflage`)**؛ تغيّر لون جلدها لتندمج مع الأغصان والأوراق هربًا من المفترسات وتسللًا نحو الحشرات، وتمتلك **عينين تتحركان بشكل مستقل (`independent eyes`)** لرؤية محيطها بالكامل في وقت واحد.
6. **ثعلب الفنك (Fennec Fox):**
   - يعيش في الصحراء الكبرى؛ ويمتلك **أذنين كبيرتين جدًا (`large ears`)** تعملان على تبريد جسمه بتبديد الحرارة الزائدة والتقاط أصوات الفرائس تحت الرمل، كما أنه حيوان **ليلي (`nocturnal`)** يختبئ في الجحور نهارًا هربًا من الشمس.

---

## 6. مهارات المحادثة وكتابة البراجراف (Dialogue & Writing Tips)
### أ) جمل مفتاحية للمحادثة (Dialogue Frames)
- *What are you reading about?* — *I'm reading an article about how animals adapt to extreme habitats.*
- *How do polar bears stay warm in the Arctic?* — *They have thick white fur and a layer of blubber under their skin.*
- *Why do chameleons change their skin color?* — *They use camouflage to blend in with their environment and hide from predators.*
- *How can we protect endangered species?* — *We should protect their natural habitats and stop pollution.*

### ب) نموذج براجراف امتحاني (110 كلمات) — How Animals Adapt to Their Environments
> Animals live in many different habitats around the world, from freezing polar areas to scorching deserts. To survive in these extreme environments, every species develops amazing physical and behavioral adaptations. For example, polar bears have thick white fur and a heavy layer of blubber to keep warm and blend in with the snow. Penguins also have waterproof feathers and huddle together against icy winds. In hot deserts, camels have wide padded feet for walking on soft sand, long eyelashes against sandstorms, and a hump that stores fat for energy. Meanwhile, the fennec fox is nocturnal and uses its large ears to stay cool. Finally, chameleons use clever camouflage to hide from predators. Protecting wildlife habitats is essential so these wonderful creatures never become extinct.

- **نصيحة ذهبية للكتابة**: ابدأ بجملة افتتاحية عامة (**Topic Sentence**)، ثم استخدم أدوات الربط (**For example / Also / Meanwhile / Finally**)، واذكر 3 إلى 4 أمثلة محددة مع ربط كل حيوان بتكيفه الصحيح، واختم بجملة تدعو لحماية الحياة البرية.
MD;

        $mindmap = C::node(
            'e07-root',
            'Unit 10: Animal Adaptations (تكيف الحيوانات)',
            'المفردات الأساسية للبيئات وأعضاء الجسم، المرادفات والبادئات، الفروق اللغوية، أشهر أمثلة التكيف، ومهارات المحادثة والبراجراف.',
            [
                C::node(
                    'e07-b1',
                    'المفردات والبيئات (Vocabulary & Habitats)',
                    'مصطلحات التكيف والبيئات الطبيعية وسلوكيات البقاء والحفاظ على الحياة البرية.',
                    [
                        C::node('e07-b1-1', 'أنواع البيئات (Habitats)', 'polar/arctic، desert، rainforest، wetland، مع ecosystem وextreme weather وclimate.'),
                        C::node('e07-b1-2', 'البقاء والتمويه (Survival)', 'adapt، camouflage، blend in with، predator، prey، shelter، survive، protect.'),
                        C::node('e07-b1-3', 'السلوكيات والانقراض', 'hibernate/hibernation، migrate/migration، nocturnal، endangered، extinct/extinction.'),
                    ]
                ),
                C::node(
                    'e07-b2',
                    'أجزاء الجسم والتكيف التركيبي',
                    'التراكيب الجسدية التي تمنح الحيوانات القدرة على التدفئة أو التبريد أو الحركة أو الدفاع.',
                    [
                        C::node('e07-b2-1', 'العزل والحماية من البرد', 'blubber (طبقة الدهن)، thick fur (الفراء الكثيف)، waterproof feathers (الريش المقاوم للماء).'),
                        C::node('e07-b2-2', 'تكيفات الصحراء والحركة', 'fat-storing hump، wide padded feet، long eyelashes، large ears، webbed feet.'),
                        C::node('e07-b2-3', 'التنفس والدفاع والصيد', 'gills (خياشيم)، scales (حراشف)، claws (مخالب)، beak (منقار)، venom (سم).'),
                    ]
                ),
                C::node(
                    'e07-b3',
                    'أشهر حيوانات القراءة (Famous Animals)',
                    'الربط الدقيق بين كل حيوان وبيئته وتكيفاته التركيبية والسلوكية.',
                    [
                        C::node('e07-b3-1', 'الحيوانات القطبية', 'Polar Bear (فراء ودهن)، Penguin (التجمع المتلاصق وريش مقاوم)، Arctic Fox (تغير لون الفراء موسميًا).'),
                        C::node('e07-b3-2', 'حيوانات الصحراء', 'Camel (سنام يخزن الدهون وأقدام مبطنة ورموش طويلة) وFennec Fox (أذنان كبيرتان للتبريد ونشاط ليلي).'),
                        C::node('e07-b3-3', 'بطلة التمويه (Chameleon)', 'الحرباء تغير لون جلدها للاندماج مع البيئة وتمتلك عينين تتحركان باستقلالية تامة.'),
                    ]
                ),
                C::node(
                    'e07-b4',
                    'المرادفات واشتقاق الكلمات (Word Formation)',
                    'المرادفات والمتضادات والبادئات واللاحقات الأكثر تكرارًا في أسئلة الامتحان.',
                    [
                        C::node('e07-b4-1', 'المرادفات والمتضادات', 'adapt/resist، predator/prey، rare/common، extinct/alive، harsh/mild، hide/appear، protect/harm، thick/thin.'),
                        C::node('e07-b4-2', 'اللاحقات (Suffixes)', '-ation (adaptation/hibernation)، -ive (adaptive)، -al (seasonal/survival)، -er (hunter/swimmer).'),
                        C::node('e07-b4-3', 'البادئات (Prefixes)', 'en- (endangered)، un- (uncommon/unsafe)، dis- (disappear)، bio- (biodiversity/biology).'),
                    ]
                ),
                C::node(
                    'e07-b5',
                    'الفروق اللغوية والمهارات (Notes & Skills)',
                    'التفريق بين الكلمات المتشابهة وإتقان المحادثة والبراجراف.',
                    [
                        C::node('e07-b5-1', 'فروق متشابهة (Traps)', 'adapt to (يتكيف مع) مقابل adopt (يتبنى)؛ وdesert (صحراء) مقابل dessert (حلوى).'),
                        C::node('e07-b5-2', 'الطقس والتعبيرات الاصطلاحية', 'weather (طقس قصير) مقابل climate (مناخ دائم)؛ protect from/against؛ die out = become extinct.'),
                        C::node('e07-b5-3', 'المحادثة والبراجراف', 'صياغة أسئلة وإجابات عن التكيف وكتابة براجراف مترابط بأمثلة متنوعة عن Animal Adaptations.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e07-q01',
                1,
                'A thick layer of fat under the skin of polar bears and penguins that keeps them warm is called ______.',
                [
                    'venom',
                    'blubber',
                    'gills',
                    'scales',
                ],
                1,
                'كلمة «blubber» تعني طبقة الدهن السميكة تحت جلد الحيوانات القطبية كالدب القطبي والبطريق لحفظ حرارة الجسم في البرد الشديد.',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q02',
                2,
                'Chameleons use ______ to change their skin color and hide from enemies.',
                [
                    'camouflage',
                    'hibernation',
                    'migration',
                    'extinction',
                ],
                0,
                '«camouflage» تعني التمويه والتخفي اللوني، وهو السلاح الرئيسي للحرباء للاختباء من المفترسات والاندماج مع البيئة.',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q03',
                3,
                'An animal that hunts and eats other animals for food is known as a ______.',
                [
                    'shelter',
                    'prey',
                    'predator',
                    'habitat',
                ],
                2,
                '«predator» هو الحيوان المفترس الذي يصطاد غيره، أما «prey» فهي الفريسة التي يتم اصطيادها.',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q04',
                4,
                'Some bears and frogs ______ during the freezing winter months to save their energy.',
                [
                    'endanger',
                    'adopt',
                    'huddle',
                    'hibernate',
                ],
                3,
                'الفعل «hibernate» يعني يدخل في بيات شتوي (نوم عميق طوال الشتاء) لتوفير الطاقة عند ندرة الغذاء.',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q05',
                5,
                'Animals that are active at night and sleep during the hot day, like the fennec fox, are called ______.',
                [
                    'polar',
                    'nocturnal',
                    'extinct',
                    'waterproof',
                ],
                1,
                'الصفة «nocturnal» تصف الحيوانات ليلية النشاط مثل ثعلب الفنك والبوم لتجنب حرارة النهار أو للصيد ليلاً.',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q06',
                6,
                'Many birds ______ to warmer countries every autumn to find food and escape the cold.',
                [
                    'blend in',
                    'die out',
                    'migrate',
                    'resist',
                ],
                2,
                'الفعل «migrate» يعني يهاجر موسميًا من مكان لآخر بحثًا عن الدفء والغذاء، والاسم منه «migration».',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q07',
                7,
                'Fish cannot breathe air like humans; they use their ______ to take oxygen from water.',
                [
                    'gills',
                    'feathers',
                    'claws',
                    'humps',
                ],
                0,
                '«gills» هي الخياشيم التي تمكّن الأسماك من استخلاص الأكسجين المذاب والتنفس تحت الماء.',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q08',
                8,
                'Ducks, frogs, and penguins have ______ feet that help them swim quickly through water.',
                [
                    'padded',
                    'harsh',
                    'scarce',
                    'webbed',
                ],
                3,
                '«webbed feet» تعني أقدامًا مكفّفة بأغشية بين الأصابع تساعد الطيور المائية والضفادع على السباحة بكفاءة.',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q09',
                9,
                'What does a camel mainly store inside its hump to survive long journeys in the desert?',
                [
                    'Fresh drinking water',
                    'Soft desert sand',
                    'Fat for energy',
                    'Cold arctic air',
                ],
                2,
                'معلومة قراءة مهمة: سنام الجمل يخزن «الدهون» (fat) التي تتحول إلى طاقة عند قلة الغذاء، وليس ماءً مخزنًا بشكل مباشر.',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q10',
                10,
                'The fennec fox has very large ears mainly in order to ______.',
                [
                    'release body heat and stay cool',
                    'swim faster in icy rivers',
                    'store extra fat for winter',
                    'fly away from desert predators',
                ],
                0,
                'الأذنان الكبيرتان لثعلب الفنك تعملان كمبرد طبيعي لتبديد الحرارة الزائدة في الصحراء، كما تساعدانه في سماع الفرائس تحت الرمل.',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q11',
                11,
                'How does the arctic fox use its fur to stay safe across different seasons?',
                [
                    'It loses all its fur in winter.',
                    'It grows waterproof feathers in summer.',
                    'Its fur turns bright green near snow.',
                    'Its fur changes color from white in winter to brown in summer.',
                ],
                3,
                'يتميز الثعلب القطبي بتغير لون فرائه موسميًا (seasonal fur color change): أبيض للتمويه في ثلوج الشتاء، وبني أو رمادي للصخور في الصيف.',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q12',
                12,
                'Penguins survive freezing polar storms by using waterproof feathers and ______ together for warmth.',
                [
                    'migrating',
                    'huddling',
                    'adopting',
                    'hunting',
                ],
                1,
                'التعبير «huddle together» يعني التجمع المتلاصق في مجموعات، وهو التكيف السلوكي الشهير للبطاريق للاحتفاظ بالدفء في العواصف القطبية.',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q13',
                13,
                'Besides camouflage, what other remarkable physical adaptation helps a chameleon watch for danger?',
                [
                    'Eyes that move independently in different directions',
                    'Wide padded feet for walking on snow',
                    'Sharp venom glands inside its tail',
                    'A thick layer of blubber under its skin',
                ],
                0,
                'تمتلك الحرباء عينين تتحركان بشكل مستقل (independent eyes) مما يمنحها رؤية شاملة لمحيطها لاكتشاف المفترسات والفرائس معًا.',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q14',
                14,
                'Living creatures must quickly ______ to sudden changes in their natural habitat.',
                [
                    'adopt',
                    'accept',
                    'affect',
                    'adapt',
                ],
                3,
                'انتبه للفرق بين «adapt to» (يتكيف مع) و«adopt» (يتبنى طفلاً أو فكرة)؛ والجملة تتحدث عن التكيف مع التغيرات البيئية.',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q15',
                15,
                'After our delicious dinner, we ordered chocolate cake for ______.',
                [
                    'desert',
                    'wetland',
                    'dessert',
                    'climate',
                ],
                2,
                '«dessert» (بحرفي s) تعني الحلوى بعد الطعام، بينما «desert» (بحرف s واحد) تعني الصحراء.',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q16',
                16,
                'Although the ______ today is rainy, Egypt generally has a warm, sunny ______ all year round.',
                [
                    'climate / weather',
                    'weather / climate',
                    'shelter / habitat',
                    'ecosystem / species',
                ],
                1,
                '«weather» تصف حالة الطقس ليوم أو فترة قصيرة، أما «climate» فتصف المناخ العام السائد لمنطقة على مدى سنوات طويلة.',
                'hard'
            ),
            C::mcq(
                'p3en-e07-q17',
                17,
                'If we do not stop destroying rainforests, thousands of rare wildlife species will soon ______.',
                [
                    'blend in',
                    'huddle up',
                    'set off',
                    'die out',
                ],
                3,
                'العبارة الاصطلاحية «die out» تعني ينقرض تمامًا وتساوي في المعنى «become extinct».',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q18',
                18,
                'A polar bear\'s white coat allows it to ______ with the snowy landscape around it.',
                [
                    'die out',
                    'adapt from',
                    'blend in',
                    'give up',
                ],
                2,
                'الفعل المركب «blend in with» يعني يندمج ويتماهى لونيًا مع البيئة المحيطة بحيث يصعب تمييزه.',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q19',
                19,
                'Camels have long eyelashes that protect their eyes ______ blowing desert sand.',
                [
                    'with',
                    'from',
                    'into',
                    'about',
                ],
                1,
                'الفعل «protect» يأخذ حرف الجر «from» أو «against» بمعنى يحمي من خطر معين.',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q20',
                20,
                'The desert environment is very "harsh" for most plants. The antonym (opposite) of "harsh" is ______.',
                [
                    'mild',
                    'extreme',
                    'severe',
                    'thick',
                ],
                0,
                'كلمة «harsh» معناها قاسٍ أو شديد (ومرادفها extreme / severe)، لذا فإن مضادها الصحيح هو «mild» (معتدل ولطيف).',
                'medium'
            ),
            C::mcq(
                'p3en-e07-q21',
                21,
                'Snow leopards are "rare" animals in the mountains. Which word is the antonym of "rare"?',
                [
                    'endangered',
                    'scarce',
                    'common',
                    'extinct',
                ],
                2,
                'كلمة «rare» تعني نادر (ومرادفها scarce)، ومضادها الصحيح هو «common» أي شائع أو منتشر.',
                'easy'
            ),
            C::mcq(
                'p3en-e07-q22',
                22,
                'We add the prefix "______" to the noun "danger" to form the verb meaning "put in danger of extinction".',
                [
                    'dis-',
                    'un-',
                    'bio-',
                    'en-',
                ],
                3,
                'إضافة البادئة «en-» إلى «danger» تكوّن الفعل «endanger» والصفة «endangered» (مهدد بالانقراض).',
                'hard'
            ),
            C::mcq(
                'p3en-e07-q23',
                23,
                'To turn the verb "adapt" into an adjective meaning "able to change to suit new conditions", we add the suffix "______".',
                [
                    '-ive',
                    '-er',
                    '-ation',
                    '-al',
                ],
                0,
                'إضافة اللاحقة «-ive» للفعل «adapt» تعطي الصفة «adaptive» (تكيّفي)، بينما «-ation» تعطي الاسم «adaptation».',
                'hard'
            ),
            C::mcq(
                'p3en-e07-q24',
                24,
                'In the word "biodiversity", the prefix "bio-" refers to ______.',
                [
                    'cold weather',
                    'life and living things',
                    'the opposite action',
                    'dry desert land',
                ],
                1,
                'البادئة «bio-» تعني الحياة أو الكائنات الحية، كما في «biology» (علم الأحياء) و«biodiversity» (التنوع البيولوجي).',
                'hard'
            ),
            C::tf(
                'p3en-e07-q25',
                25,
                'The camel\'s wide padded feet help it walk easily across hot, soft desert sand without sinking.',
                true,
                'العبارة صحيحة؛ فالأقدام العريضة المبطّنة (wide padded feet) توزّع وزن الجمل وتمنعه من الغوص في الرمال الساخنة.',
                'easy'
            ),
            C::tf(
                'p3en-e07-q26',
                26,
                'The words "adapt" and "adopt" have the exact same meaning and can always be used interchangeably.',
                false,
                'العبارة خاطئة؛ لأن «adapt (to)» تعني يتكيف مع البيئة أو الظروف، أما «adopt» فتعني يتبنى طفلاً أو فكرة أو سياسة.',
                'medium'
            ),
            C::tf(
                'p3en-e07-q27',
                27,
                'The antonym of "extinct" is "alive", and the antonym of "protect" is "harm".',
                true,
                'العبارة صحيحة؛ فمضاد منقرض (extinct) هو حيّ/موجود (alive)، ومضاد يحمي (protect) هو يؤذي (harm).',
                'easy'
            ),
            C::tf(
                'p3en-e07-q28',
                28,
                'In English, "prey" means the animal that hunts and kills other creatures for food.',
                false,
                'العبارة خاطئة؛ فالمفترس الصياد هو «predator»، أما «prey» فهي الفريسة التي تتعرض للاصطياد.',
                'easy'
            ),
            C::tf(
                'p3en-e07-q29',
                29,
                'Adding the suffix "-ation" to the verb "hibernate" forms an adjective describing winter sleep.',
                false,
                'العبارة خاطئة؛ لأن اللاحقة «-ation» تحوّل الفعل «hibernate» إلى اسم «hibernation» (البيات الشتوي)، وليس إلى صفة.',
                'medium'
            ),
            C::tf(
                'p3en-e07-q30',
                30,
                'A well-structured paragraph on "How Animals Adapt to Their Environments" should combine a clear topic sentence with concrete examples like camels, polar bears, or chameleons.',
                true,
                'العبارة صحيحة؛ فالبراجراف الامتحاني القوي يبدأ بجملة موضوع واضحة ثم يدعمها بأمثلة محددة وروابط مناسبة وخاتمة عن حماية الحياة البرية.',
                'medium'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e07',
            'moe-p3-t2-en-e07',
            'Unit 10: مفردات ونصوص تكيف الحيوانات (Animal Adaptations Vocabulary)',
            'المفردات والقراءة',
            self::UNIT_TITLE,
            'uqoO5caNJd8',
            51,
            'More English - Mai Magedy',
            $contentAr,
            $mindmap,
            $questions
        );
    }

    /**
     * Lesson e08: Unit 10 Complete Grammar — Reported Questions.
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson08ReportedQuestions(): array
    {
        $contentAr = <<<'MD'
## 1. ما هو السؤال في الكلام المنقول (Reported Questions)؟
عندما ننقل سؤالاً طرحه شخص ما إلى شخص آخر دون استخدام كلماته الحرفية بين علامتي تنصيص (`"..."`)، نسمي ذلك **السؤال في الكلام المنقول (`Reported / Indirect Question`)**.
- **القاعدة الأساسية الأولى**: السؤال المنقول **يتحول إلى جملة خبرية**؛ لذا نحذف علامتي التنصيص (`" "`) ونحذف علامة الاستفهام (`?`) ونضع في النهاية **نقطة (`.`)**!

---

## 2. أفعال القول في السؤال المنقول (Reporting Verbs) — وفخ المفعول!
نستخدم أفعال قول مناسبة للسؤال بدلاً من `said / said to`، وانتبه جيدًا لقاعدة **المفعول الشخصي (Object)**:

| فعل القول (Reporting Verb) | هل يأتي بعده مفعول شخصي؟ | مثال صحيح ✅ | خطأ شائع ❌ |
| --- | --- | --- | --- |
| **asked** | نعم (مع مفعول **أو بدونه**) | She **asked me** where I lived. / She **asked** where I lived. | — |
| **wanted to know** | **لا أبدًا!** (بدون مفعول) | He **wanted to know** if camels stored fat. | ❌ He wanted to know **me** if... |
| **wondered** | **لا أبدًا!** (بدون مفعول) | Sara **wondered** why penguins huddled together. | ❌ Sara wondered **me** why... |
| **inquired** | **لا أبدًا!** (بدون مفعول) | The tourist **inquired** when the museum opened. | ❌ The tourist inquired **us** when... |

> **فخ امتحاني قاتل**: إذا رأيت مفعولاً شخصيًا بعد الفراغ مثل (`me / him / her / us / them / Ali`)، فلا يجوز اختيار `wondered` أو `wanted to know` أو `inquired` إطلاقًا؛ **الفعل الصحيح الوحيد بينها هو `asked`**!

---

## 3. القاعدة الذهبية لترتيب الجملة (THE GOLDEN WORD-ORDER RULE)
بعد أداة الربط (`if / whether` أو أداة الاستفهام `Wh-`)، يجب تحويل ترتيب السؤال (`Aux + Subject + Verb`) إلى **ترتيب الجملة الخبرية (`Subject + Verb`)**:

> **الصيغة الذهبية:** `Reporting Verb + Connector (if / whether / Wh-) + Subject + Verb + ... (.)`

- **Direct:** `"Where is the fennec fox?"` -> **Reported:** `He asked where the fennec fox was.` ✅ (وليس ❌ `where was the fennec fox?`)
- **Direct:** `"Can penguins fly?"` -> **Reported:** `She asked if penguins could fly.` ✅ (وليس ❌ `if could penguins fly`)

---

## 4. نوعا الأسئلة في الكلام المنقول (Two Types of Questions)

### أ) النوع الأول: أسئلة هل (Yes / No Questions)
تبدأ في الكلام المباشر بفعل مساعد أو ناقص (`Do, Does, Did, Am, Is, Are, Was, Were, Have, Has, Had, Can, Will, May, Must`).
- **أداة الربط**: نربط بـ **`if`** أو **`whether`**.
- **متى نُفضّل `whether`؟** نستخدم **`whether`** (وليست `if`) خاصةً عند وجود **`or not`** مباشرة بعدها (`whether or not ...`) أو في آخر الجملة (`whether ... or not`).
- **أمثلة محلولة (Direct -> Reported):**
  - `"Do camels store water?"` -> `She asked **if / whether** camels stored water.`
  - `"Is the arctic fox white in winter?"` -> `He wanted to know **if / whether** the arctic fox was white in winter.`
  - `"Have you visited the wildlife park?"` -> `Mona asked me **if / whether** I had visited the wildlife park.`
  - `"Will you join the trip or not?"` -> `He asked **whether** I would join the trip **or not**.`

### ب) النوع الثاني: أسئلة أدوات الاستفهام (Wh- Questions)
تبدأ بأداة استفهام (`what, where, when, why, who, which, whose, how, how long, how many, how much, how often`).
- **أداة الربط**: نربط **بنفس أداة الاستفهام** الموجودة في السؤال المباشر.
- **تحذير خطير**: لا تضع أبدًا **`that`** أو **`if`** قبل أداة الاستفهام! (❌ `He asked if where...` / ❌ `He asked that why...`).
- **أمثلة محلولة (Direct -> Reported):**
  - `"Where do polar bears live?"` -> `He asked **where** polar bears lived.`
  - `"How many legs does a spider have?"` -> `She wondered **how many legs** a spider had.`
  - `"Why are chameleons changing color?"` -> `The boy asked **why** chameleons were changing color.`

---

## 5. قاعدة `do / does / did` في الإثبات والنفي (Crucial Auxiliary Rule)
1. **في السؤال المثبت (`do / does`)**: **نحذف** `do / does` تمامًا ونحوّل الفعل الأساسي إلى **ماضي بسيط (`Past Simple`)**:
   - `"Where do you live?"` -> `She asked me where I **lived**.`
   - `"Does Ali like science?"` -> `He asked if Ali **liked** science.`
2. **في السؤال المثبت (`did`)**: **نحذف** `did` تمامًا ونحوّل الفعل الأساسي إلى **ماضي تام (`had + p.p.`)**:
   - `"When did the train arrive?"` -> `He asked when the train **had arrived**.`
   - `"Did you see the documentary?"` -> `She asked me if I **had seen** the documentary.`
3. **في السؤال المنفي (`don't / doesn't / didn't`) — فخ مهم جدًا!**:
   - **لا تُحذف أدوات النفي!** بل نحوّل `don't / doesn't` إلى **`didn't + inf.`**، ونحوّل `didn't` إلى **`hadn't + p.p.`**:
   - `"Why don't penguins fly?"` -> `He asked why penguins **didn't fly**.`
   - `"Why didn't you answer the phone?"` -> `My father asked me why I **hadn't answered** the phone.`

---

## 6. جدول ترحيل الأزمنة الكامل (Full Tense Backshift Table)
عندما يكون فعل القول في **الماضي** (`asked / wondered / wanted to know / inquired`) نُرحّل الزمن خطوة للماضي:

| الزمن في السؤال المباشر (Direct) | الزمن في السؤال المنقول (Reported) | مثال مباشر -> منقول |
| --- | --- | --- |
| `am / is / are` | `was / were` | `"Are you ready?"` -> `He asked if I **was** ready.` |
| **Present Simple** (`V1 / V-s`) | **Past Simple** (`V2`) | `"Where do they work?"` -> `She asked where they **worked**.` |
| **Present Continuous** (`am/is/are + V-ing`) | **Past Continuous** (`was/were + V-ing`) | `"What are you reading?"` -> `He asked what I **was reading**.` |
| **Past Simple** (`V2 / did + inf.`) | **Past Perfect** (`had + p.p.`) | `"Did Mona win?"` -> `He asked if Mona **had won**.` |
| **Present Perfect** (`have/has + p.p.`) | **Past Perfect** (`had + p.p.`) | `"Have they arrived?"` -> `She asked if they **had arrived**.` |
| **`will`** | **`would`** | `"Will it rain?"` -> `He wondered if it **would** rain.` |
| **`can`** | **`could`** | `"Can camels swim?"` -> `She asked if camels **could** swim.` |
| **`may`** | **`might`** | `"May I leave early?"` -> `He asked if he **might** leave early.` |
| **`must`** | **`had to`** | `"Must we finish today?"` -> `They asked if they **had to** finish that day.` |

---

## 7. تحويل الضمائر وظروف الزمان والمكان (Pronouns, Time & Place)
- **الضمائر**: تتغير حسب المتكلم والمخاطب (`I -> he/she`، `you -> I/he/she/they`، `my -> his/her`، `your -> my/his/her`، `we -> they`).
- **جدول تحويل ظروف الزمان والمكان وأسماء الإشارة**:

| المباشر (Direct) | المنقول (Reported) | المباشر (Direct) | المنقول (Reported) |
| --- | --- | --- | --- |
| `now` | `then` | `yesterday` | `the day before / the previous day` |
| `today` | `that day` | `last week` | `the week before / the previous week` |
| `tonight` | `that night` | `here` | `there` |
| `tomorrow` | `the next / following day` | `this / these` | `that / those` |

---

## 8. متى لا نُرحّل الزمن؟ (Exceptions — NO Backshift!)
1. **إذا كان فعل القول مضارعًا أو مستقبلاً** (`asks / wants to know / wonders / is asking`):
   - **لا يتغير الزمن**، لكن نطبق الترتيب الخبري ونحذف `do/does`!
   - `"Where does Omar live?"` -> `She **asks** where Omar **lives**.` ✅
2. **الحقائق العلمية الثابتة (`Scientific Facts`)**:
   - يمكن بقاء الفعل في المضارع البسيط لأنه حقيقة دائمة لا تتغير:
   - `The teacher asked why penguins **huddle** together in winter.` ✅
   - `He asked how fish **breathe** underwater.` ✅
3. **الأسئلة المهذبة غير المباشرة (`Polite Indirect Questions`)**:
   - تبدأ بعبارات مهذبة مثل: `Could you tell me ...?` / `Do you know ...?` / `Can you tell me ...?`
   - هنا **لا نرحّل الزمن**، لكننا نلتزم بـ **الترتيب الخبري (`Subject + Verb`)** ونُبقي علامة الاستفهام (`?`) لأن العبارة الافتتاحية نفسها سؤال!
   - ✅ `Could you tell me where **the museum is**?` (❌ `where is the museum?`)
   - ✅ `Do you know if **the train has arrived**?` (❌ `if has the train arrived?`)

---

## 9. أشهر أفخاخ امتحان الشهادة الإعدادية (Exam Traps: Correct & Rewrite)
### أ) تدريبات تصحيح الكلمة بين الأقواس (Complete with the correct form)
1. Mona asked me where I `(go)` the previous day. -> **`had gone`** (بسبب وجود `the previous day` الدالة على الماضي البسيط في المباشر، فيتحول لماضي تام).
2. He `(wondered)` me if I could help him. -> **`asked`** (لوجود المفعول `me` بعد الفراغ، و`wondered` لا يأخذ مفعولاً).
3. She asked me `(that)` I liked animals. -> **`if / whether`** (سؤال هل نربط فيه بـ `if` أو `whether` وليس `that`).
4. Could you tell me what time `(does the film start)`? -> **`the film starts`** (الترتيب الخبري وحذف `does` بدون ترحيل الزمن).
5. The teacher asked why `(were the students)` late. -> **`the students were`** (الفاعل أولاً ثم الفعل).

### ب) تدريبات إعادة الصياغة (Rewrite using the word in brackets)
1. `"Did you finish your homework yesterday?"` Ali asked me. **(if)**
   - **الحل:** `Ali asked me if I had finished my homework the day before.`
2. `"Where are you going now?"` Sara asked Huda. **(wanted to know)**
   - **الحل:** `Sara wanted to know where Huda was going then.` *(لاحظ حذف المفعول بعد `wanted to know` وتحويل `now -> then`)*
3. `"Why didn't you come to the club last week?"` Omar asked me. **(asked)**
   - **الحل:** `Omar asked me why I hadn't come to the club the week before.` *(لاحظ الإبقاء على النفي بتحويل `didn't -> hadn't + p.p.`)*
4. `"Will it rain tomorrow or not?"` He asked. **(whether)**
   - **الحل:** `He asked whether it would rain the following day or not.`
MD;

        $mindmap = C::node(
            'e08-root',
            'Unit 10: Reported Questions (السؤال في الكلام المنقول)',
            'القواعد الكاملة لتحويل الأسئلة المباشرة (Yes/No وWh-) إلى كلام منقول: أفعال القول، الترتيب الخبري، ترحيل الأزمنة، الاستثناءات، وأفخاخ الامتحان.',
            [
                C::node(
                    'e08-b1',
                    'أفعال القول والترقيم (Reporting Verbs)',
                    'اختيار فعل القول المناسب والالتزام بعلامات الترقيم الصحيحة.',
                    [
                        C::node('e08-b1-1', 'الفعل asked', 'الفعل الوحيد بين المجموعة الذي يصح أن يليه مفعول شخصي (asked me) أو بدون مفعول.'),
                        C::node('e08-b1-2', 'أفعال بلا مفعول شخصي', 'wanted to know / wondered / inquired لا يأتي بعدها مفعول شخصي أبدًا.'),
                        C::node('e08-b1-3', 'حذف الأقواس والاستفهام', 'نحذف علامتي التنصيص وعلامة الاستفهام (?) ونختم الجملة المنقولة بنقطة (.).'),
                    ]
                ),
                C::node(
                    'e08-b2',
                    'أدوات الربط والترتيب الذهبي',
                    'القاعدة الذهبية التي تضمن حل كل أسئلة التصحيح وإعادة الصياغة.',
                    [
                        C::node('e08-b2-1', 'أسئلة هل (Yes/No)', 'نربط بـ if أو whether، ونفضل whether خاصة مع وجود or not.'),
                        C::node('e08-b2-2', 'أسئلة الاستفهام (Wh-)', 'نربط بنفس أداة الاستفهام (where/what/why/how) ولا نضع قبلها that أو if أبدًا.'),
                        C::node('e08-b2-3', 'الترتيب الخبري (S + V)', 'نقدم الفاعل على الفعل دائمًا بعد أداة الربط بدلاً من ترتيب السؤال.'),
                    ]
                ),
                C::node(
                    'e08-b3',
                    'قاعدة do/does/did وترحيل الأزمنة',
                    'التعامل الدقيق مع الأفعال المساعدة وترحيل كل زمن خطوة للماضي.',
                    [
                        C::node('e08-b3-1', 'حذف do / does / did', 'نحذف do/does -> ماضي بسيط؛ ونحذف did -> ماضي تام (had + p.p.).'),
                        C::node('e08-b3-2', 'فخ النفي في السؤال', 'لا تُحذف أداة النفي: don\'t/doesn\'t -> didn\'t + inf. وdidn\'t -> hadn\'t + p.p.'),
                        C::node('e08-b3-3', 'جدول Backshift الكامل', 'is/are -> was/were، مضارع مستمر -> ماضي مستمر، will->would، can->could، must->had to.'),
                    ]
                ),
                C::node(
                    'e08-b4',
                    'الضمائر وظروف الزمان والمكان',
                    'تعديل الإشارات الشخصية والزمنية والمكانية لتناسب لحظة نقل الكلام.',
                    [
                        C::node('e08-b4-1', 'تحويل الضمائر', 'تتغير I/you/my/your/we حسب هوية المتكلم والمخاطب في الجملة.'),
                        C::node('e08-b4-2', 'ظروف الزمان (Time)', 'now->then، today->that day، tomorrow->the next day، yesterday->the day before، last week->the week before.'),
                        C::node('e08-b4-3', 'المكان والإشارة (Place)', 'here -> there، this -> that، these -> those عند النقل في الماضي.'),
                    ]
                ),
                C::node(
                    'e08-b5',
                    'الاستثناءات وأفخاخ الامتحان',
                    'حالات عدم ترحيل الزمن وتدريبات Correct وRewrite المتكررة.',
                    [
                        C::node('e08-b5-1', 'فعل القول المضارع والحقائق', 'مع asks / wants to know أو الحقائق العلمية الثابتة يبقى الزمن مضارعًا بلا ترحيل.'),
                        C::node('e08-b5-2', 'الأسئلة المهذبة (Polite)', 'مع Could you tell me / Do you know نستخدم الترتيب الخبري بلا ترحيل زمن ونبقي (?).'),
                        C::node('e08-b5-3', 'فخاخ Correct وRewrite', 'انتبه للمفعول بعد wondered، والترتيب الخبري، وحذف does/did، وتحويل yesterday -> the day before.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e08-q01',
                1,
                'Mona ______ me where I had spent my mid-year holiday.',
                [
                    'wondered',
                    'inquired',
                    'asked',
                    'wanted to know',
                ],
                2,
                'الفعل الوحيد بين الاختيارات الذي يصح أن يأتي بعده مفعول شخصي («me») هو «asked»؛ أما «wondered / inquired / wanted to know» فلا تأخذ مفعولاً شخصيًا أبدًا.',
                'easy'
            ),
            C::mcq(
                'p3en-e08-q02',
                2,
                'The teacher asked the students ______ polar bears lived in the Arctic.',
                [
                    'if',
                    'that',
                    'what',
                    'to',
                ],
                0,
                'هذا سؤال «هل» (Yes/No Question)، ولذلك نربط بـ «if» أو «whether» وليس «that» أو «to».',
                'easy'
            ),
            C::mcq(
                'p3en-e08-q03',
                3,
                'He asked me where ______.',
                [
                    'did the museum open',
                    'was the museum',
                    'is the museum',
                    'the museum was',
                ],
                3,
                'طبقًا للقاعدة الذهبية للترتيب الخبري، يجب تقديم الفاعل («the museum») على الفعل («was») مع ترحيل الزمن للماضي.',
                'easy'
            ),
            C::mcq(
                'p3en-e08-q04',
                4,
                'Direct: "Do camels store water?" -> Reported: She asked whether camels ______ water.',
                [
                    'store',
                    'stored',
                    'did store',
                    'were store',
                ],
                1,
                'عند تحويل سؤال يبدأ بـ «Do» وفعل القول ماضٍ («asked»)، نحذف «do» ونحوّل الفعل الأساسي إلى ماضي بسيط («stored»).',
                'easy'
            ),
            C::mcq(
                'p3en-e08-q05',
                5,
                'Sara wanted to know ______ I would attend the science fair or not.',
                [
                    'whether',
                    'that',
                    'what',
                    'unless',
                ],
                0,
                'مع وجود «or not» في السؤال المنقول نستخدم «whether» كأداة الربط الصحيحة والمفضلة.',
                'medium'
            ),
            C::mcq(
                'p3en-e08-q06',
                6,
                'Direct: "Where does Ali live?" -> Reported: Omar asked where ______.',
                [
                    'does Ali live',
                    'did Ali live',
                    'Ali lived',
                    'lived Ali',
                ],
                2,
                'في أسئلة «Wh-» نحذف «does»، ونبدأ بالفاعل ثم الفعل بالترتيب الخبري، ونرحّل المضارع البسيط إلى ماضي بسيط («Ali lived»).',
                'easy'
            ),
            C::mcq(
                'p3en-e08-q07',
                7,
                'Direct: "Did you see the chameleon?" -> Reported: Huda asked me if I ______ the chameleon.',
                [
                    'see',
                    'had seen',
                    'have seen',
                    'was seeing',
                ],
                1,
                'عند وجود «Did» في السؤال المباشر، نحذفها ونحوّل الفعل الأساسي من الماضي البسيط إلى الماضي التام («had + p.p.» -> «had seen»).',
                'medium'
            ),
            C::mcq(
                'p3en-e08-q08',
                8,
                'Direct: "What are you doing now?" -> Reported: My brother asked what I ______ then.',
                [
                    'am doing',
                    'did',
                    'had done',
                    'was doing',
                ],
                3,
                'يتحول المضارع المستمر («are doing») إلى ماضي مستمر («was doing») عند ترحيل الزمن، كما تتحول «now» إلى «then».',
                'easy'
            ),
            C::mcq(
                'p3en-e08-q09',
                9,
                'Direct: "Why don\'t penguins fly?" -> Reported: The child wondered why penguins ______.',
                [
                    'don\'t fly',
                    'didn\'t fly',
                    'not flew',
                    'hadn\'t fly',
                ],
                1,
                'انتبه لفخ النفي: لا نحذف «don\'t» بل نحوّلها إلى «didn\'t + inf.»، فتصبح الجملة «why penguins didn\'t fly».',
                'hard'
            ),
            C::mcq(
                'p3en-e08-q10',
                10,
                'Direct: "Why didn\'t you call me yesterday?" -> Reported: She asked me why I ______ her the day before.',
                [
                    'don\'t call',
                    'didn\'t called',
                    'haven\'t called',
                    'hadn\'t called',
                ],
                3,
                'تتحول «didn\'t + inf.» في السؤال المنفي إلى الماضي التام المنفي «hadn\'t + p.p.» («hadn\'t called»)، وتتحول «yesterday» إلى «the day before».',
                'hard'
            ),
            C::mcq(
                'p3en-e08-q11',
                11,
                'Direct: "Can fennec foxes survive in the desert?" -> Reported: He asked if fennec foxes ______ survive in the desert.',
                [
                    'could',
                    'can',
                    'would',
                    'might',
                ],
                0,
                'في جدول ترحيل الأفعال الناقصة (Modals)، يتحول الفعل الناقص «can» إلى «could» مع فعل القول الماضي.',
                'easy'
            ),
            C::mcq(
                'p3en-e08-q12',
                12,
                'Direct: "Will the zoo open tomorrow?" -> Reported: Salma asked if the zoo ______ open the following day.',
                [
                    'will',
                    'could',
                    'would',
                    'had to',
                ],
                2,
                'يتحول «will» إلى «would» وتتحول «tomorrow» إلى «the following day / the next day».',
                'easy'
            ),
            C::mcq(
                'p3en-e08-q13',
                13,
                'Direct: "Must we hand in the report today?" -> Reported: The students asked if they ______ hand in the report that day.',
                [
                    'must to',
                    'have to',
                    'might',
                    'had to',
                ],
                3,
                'عند ترحيل الزمن في الكلام المنقول، يتحول «must» بمعنى الإلزام إلى «had to»، وتتحول «today» إلى «that day».',
                'medium'
            ),
            C::mcq(
                'p3en-e08-q14',
                14,
                'Direct: "Have you ever seen an arctic fox?" -> Reported: Nabil asked me if I ______ an arctic fox.',
                [
                    'have ever seen',
                    'had ever seen',
                    'was ever seeing',
                    'did ever see',
                ],
                1,
                'يتحول المضارع التام («have seen») إلى الماضي التام («had seen») عند النقل بفعل قول في الماضي.',
                'medium'
            ),
            C::mcq(
                'p3en-e08-q15',
                15,
                'Which of the following sentences is grammatically CORRECT in reported speech?',
                [
                    'He inquired how long the journey took.',
                    'He inquired me how long the journey took.',
                    'He inquired that how long the journey took.',
                    'He inquired how long did the journey take.',
                ],
                0,
                'الجملة الأولى فقط صحيحة تمامًا: «inquired» بدون مفعول شخصي، الربط بأداة الاستفهام فقط دون «that»، والترتيب خبري («the journey took») بلا «did».',
                'hard'
            ),
            C::mcq(
                'p3en-e08-q16',
                16,
                'Direct: "How many books did you buy last week?" -> Reported: Karim asked me how many books I had bought ______.',
                [
                    'next week',
                    'that week',
                    'the week before',
                    'the following week',
                ],
                2,
                'عند التحويل للكلام المنقول، تتحول عبارة الزمن الماضي «last week» إلى «the week before» أو «the previous week».',
                'medium'
            ),
            C::mcq(
                'p3en-e08-q17',
                17,
                'Direct: "Are these animals endangered here?" -> Reported: The visitor wondered if ______ animals were endangered ______.',
                [
                    'those / there',
                    'these / there',
                    'those / here',
                    'that / there',
                ],
                0,
                'في الكلام المنقول يتحول اسم الإشارة الجمع «these» إلى «those»، ويتحول ظرف المكان «here» إلى «there».',
                'medium'
            ),
            C::mcq(
                'p3en-e08-q18',
                18,
                'My mother often asks me where my school bag ______.',
                [
                    'was',
                    'had been',
                    'did be',
                    'is',
                ],
                3,
                'انتبه للاستثناء: فعل القول هنا في المضارع («asks»)، ولذلك لا نرحّل الزمن فيبقى «is» مع التزام الترتيب الخبري («my school bag is»).',
                'hard'
            ),
            C::mcq(
                'p3en-e08-q19',
                19,
                'Could you tell me where ______?',
                [
                    'is the nearest station',
                    'was the nearest station',
                    'the nearest station is',
                    'does the nearest station be',
                ],
                2,
                'في الأسئلة المهذبة غير المباشرة («Could you tell me ...?»)، نلتزم بالترتيب الخبري («the nearest station is») ولا نرحّل الزمن، مع بقاء علامة الاستفهام.',
                'medium'
            ),
            C::mcq(
                'p3en-e08-q20',
                20,
                'Do you know what time ______?',
                [
                    'does the documentary start',
                    'the documentary starts',
                    'started the documentary',
                    'is starting the documentary',
                ],
                1,
                'بعد العبارة المهذبة «Do you know»، نحذف «does» ونستخدم الترتيب الخبري (الفاعل ثم الفعل بالمضارع «the documentary starts»).',
                'medium'
            ),
            C::mcq(
                'p3en-e08-q21',
                21,
                'In a science lesson, the teacher asked why penguins ______ together in freezing weather.',
                [
                    'did huddle',
                    'huddling',
                    'were huddle',
                    'huddle',
                ],
                3,
                'عند التحدث عن حقيقة علمية ثابتة (تجمع البطاريق للتدفئة)، يجوز بل ويُشاع إبقاء الفعل في المضارع البسيط («huddle») بدون ترحيل للماضي.',
                'hard'
            ),
            C::mcq(
                'p3en-e08-q22',
                22,
                'Direct: "May I borrow your dictionary?" -> Reported: Tarek asked if he ______ borrow my dictionary.',
                [
                    'might',
                    'may',
                    'will',
                    'must',
                ],
                0,
                'يتحول الفعل الناقص «may» إلى «might» عند تحويل السؤال إلى كلام منقول بفعل قول ماضٍ، كما تتحول «I -> he» و«your -> my».',
                'medium'
            ),
            C::mcq(
                'p3en-e08-q23',
                23,
                'Spot the error and choose the CORRECT version of: "She asked me if where I was going?"',
                [
                    'She asked me where was I going.',
                    'She asked me where I was going.',
                    'She asked me that where I was going.',
                    'She asked me if where I was going.',
                ],
                1,
                'الخطأ في الجملة الأصلية كان وضع «if» قبل «where» وترك علامة الاستفهام؛ والصواب الربط بـ «where» فقط مع الترتيب الخبري ونقطة في النهاية.',
                'hard'
            ),
            C::mcq(
                'p3en-e08-q24',
                24,
                'Direct: "Who broke this window?" -> Reported: The headmaster wanted to know who ______ that window.',
                [
                    'did break',
                    'breaks',
                    'had broken',
                    'has broken',
                ],
                2,
                'الفعل في السؤال المباشر ماضي بسيط («broke»)، فيترحّل إلى الماضي التام («had broken»)، وتتحول «this» إلى «that»، وهنا «who» تسأل عن الفاعل مباشرة.',
                'hard'
            ),
            C::tf(
                'p3en-e08-q25',
                25,
                'The reporting verbs "wanted to know", "wondered", and "inquired" can be followed directly by a personal object like "me" or "him".',
                false,
                'العبارة خاطئة؛ فهذه الأفعال الثلاثة لا يأتي بعدها مفعول شخصي أبدًا، بل الفعل «asked» وحده بينها هو الذي يصح أن يليه مفعول مثل «asked me».',
                'easy'
            ),
            C::tf(
                'p3en-e08-q26',
                26,
                'A reported question uses statement word order (Subject + Verb) and ends with a full stop (.), not a question mark (?).',
                true,
                'العبارة صحيحة؛ فالسؤال المنقول العادي يتحول إلى جملة خبرية ترتيبها (فاعل + فعل) وتنتهي بنقطة لا بعلامة استفهام.',
                'easy'
            ),
            C::tf(
                'p3en-e08-q27',
                27,
                'When reporting a Wh- question such as "Where do you live?", we must put "that" or "if" before the question word "where".',
                false,
                'العبارة خاطئة تمامًا؛ في أسئلة أدوات الاستفهام نربط بأداة الاستفهام نفسها مباشرة، وممنوع وضع «that» أو «if» قبلها.',
                'easy'
            ),
            C::tf(
                'p3en-e08-q28',
                28,
                'In positive reported questions, the auxiliary verbs "do", "does", and "did" are dropped, and the main verb shifts back in tense.',
                true,
                'العبارة صحيحة؛ في السؤال المثبت تُحذف «do/does» ويتحول الفعل لماضي بسيط، وتُحذف «did» ويتحول الفعل لماضي تام (had + p.p.).',
                'medium'
            ),
            C::tf(
                'p3en-e08-q29',
                29,
                'When the reporting verb is in the present tense (such as "asks" or "wants to know"), we do not backshift the verb tense in the reported question.',
                true,
                'العبارة صحيحة؛ فإذا كان فعل القول مضارعًا لا نُرحّل الزمن للماضي، وإنما نعدّل الضمائر والترتيب الخبري فقط.',
                'medium'
            ),
            C::tf(
                'p3en-e08-q30',
                30,
                'In polite indirect questions like "Could you tell me where the library is?", we must change "is" to "was" and end with a full stop.',
                false,
                'العبارة خاطئة؛ ففي الأسئلة المهذبة غير المباشرة لا نرحّل الزمن («is» تبقى مضارعًا) ونُبقي علامة الاستفهام (?) لأن «Could you tell me...?» سؤال.',
                'hard'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e08',
            'moe-p3-t2-en-e08',
            'Unit 10: قواعد السؤال في الكلام المنقول (Reported Questions)',
            'القواعد اللغوية',
            self::UNIT_TITLE,
            'h4YuK5kMfqU',
            33,
            'English with Yasmina',
            $contentAr,
            $mindmap,
            $questions
        );
    }
}
