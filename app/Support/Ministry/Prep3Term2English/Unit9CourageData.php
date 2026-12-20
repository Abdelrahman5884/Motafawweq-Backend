<?php

namespace App\Support\Ministry\Prep3Term2English;

use App\Support\Ministry\Prep3Term2EnglishCatalog as C;

/**
 * Unit 9 of Egyptian MOE 3rd Preparatory Term 2 English (2026 New Curriculum):
 * Unit 9: Courage and Survival — الشجاعة والبقاء
 *  - Lesson 1 (p3-t2-en-e05): Vocabulary, Reading & Skills (Courage & Survival)
 *  - Lesson 2 (p3-t2-en-e06): Grammar — Verb Patterns: Gerunds (V-ing) & Infinitives (to + inf.)
 */
final class Unit9CourageData
{
    private const UNIT_TITLE = 'Unit 9: Courage and Survival — الشجاعة والبقاء';

    /**
     * @return list<array{lesson: array<string, mixed>, exam: array<string, mixed>}>
     */
    public static function bundles(): array
    {
        return [
            self::lesson05Vocabulary(),
            self::lesson06Grammar(),
        ];
    }

    /**
     * Lesson 1 (e05): Unit 9 Vocabulary, Reading & Skills — Courage and Survival
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson05Vocabulary(): array
    {
        $contentAr = <<<'MD'
## نظرة عامة على الوحدة التاسعة (Unit 9: Courage and Survival)
تتناول **الوحدة التاسعة** قصص **الشجاعة والبقاء على قيد الحياة (Courage & Survival)** ومواجهة الأخطار في البيئات القاسية مثل البحار العاصفة والصحارى والجبال والبرية. يتعلم الطالب في هذا الدرس المفردات الأساسية للبقاء والإنقاذ، جدول المترادفات والمتضادات، البادئات واللاحقات، الملاحظات اللغوية الدقيقة، إضافةً إلى مهارات القراءة والمحادثة وكتابة فقرة إنشائية نموذجية عن **قصة شجاعة وبقاء**.

---

## 1. أهم المفردات الأساسية (Key Vocabulary)

### أولاً: مفردات الشجاعة والتحدي والإصرار (Courage, Bravery & Challenges)
| الكلمة (Word) | النوع (Part of Speech) | المعنى بالعربية | مثال توضيحي (Example) |
| :--- | :---: | :--- | :--- |
| **courage** | n. | الشجاعة / الجرأة | It takes great **courage** to face your fears. |
| **courageous** | adj. | شجاع / جريء | The **courageous** firefighter saved two children. |
| **bravery** | n. | البسالة / الشجاعة | She won a medal for her **bravery** during the flood. |
| **brave** | adj. | شجاع / باسل | Be **brave** and never give up hope. |
| **challenge** | n. / v. | تحدٍّ / يتحدى | Crossing the desert on foot is a real **challenge**. |
| **challenging** | adj. | صعب / مليء بالتحدي | Climbing high mountains is a **challenging** task. |
| **overcome** | v. *(overcame / overcome)* | يتغلب على / يجتاز | He worked hard to **overcome** his fear of water. |
| **determination** | n. | العزيمة / الإصرار | With strong **determination**, you can achieve anything. |
| **determined** | adj. | مُصمِّم / عازم على | The explorer was **determined** to reach the summit. |
| **endurance** | n. | القدرة على التحمّل / الصبر | Marathon runners need great physical **endurance**. |
| **hero** | n. *(pl. heroes)* | بطل | The lifeguard became a local **hero** after the rescue. |
| **heroic** | adj. | بطولي | Everyone praised his **heroic** actions at sea. |
| **inspire** | v. | يُلهِم / يُحفِّز | True survival stories **inspire** young people. |
| **inspiring** | adj. | مُلهِم | Her recovery from the accident is truly **inspiring**. |

### ثانياً: مفردات البقاء والإنقاذ والأخطار (Survival, Rescue & Emergencies)
| الكلمة (Word) | النوع (Part of Speech) | المعنى بالعربية | مثال توضيحي (Example) |
| :--- | :---: | :--- | :--- |
| **survive** | v. | ينجو / يبقى على قيد الحياة | Luckily, all passengers **survived** the storm. |
| **survival** | n. | البقاء على قيد الحياة / النجاة | Clean water is essential for **survival** in the desert. |
| **survivor** | n. | ناجٍ (شخص نجا من خطر) | Rescuers found one **survivor** on the rocky shore. |
| **rescue** | v. / n. | يُنقذ / عملية إنقاذ | A helicopter arrived to **rescue** the lost hikers. |
| **rescuer** | n. | مُنقِذ | Every **rescuer** carried ropes and medical gear. |
| **shelter** | n. / v. | مأوى / ملجأ / يحتمي | They built a wooden **shelter** from the freezing wind. |
| **compass** | n. | بوصلة (لتحديد الاتجاهات) | Always carry a **compass** and a map in the forest. |
| **first-aid kit** | n. | حقيبة الإسعافات الأولية | Keep a **first-aid kit** in your backpack for injuries. |
| **emergency** | n. | حالة طوارئ | Call 123 immediately in a medical **emergency**. |
| **danger** | n. | خطر | Warning signs alert swimmers to the **danger**. |
| **dangerous** | adj. | خطير | Sailing in thick fog is extremely **dangerous**. |
| **risk** | n. / v. | مخاطرة / يجازف | Don't take an unnecessary **risk** on icy roads. |
| **risky** | adj. | محفوف بالمخاطر | Exploring deep caves alone is a **risky** adventure. |
| **panic** | v. *(panicked)* / n. | يصاب بالذعر / فزع | Do not **panic** if you get lost in the mountains. |
| **stay calm** | phrase | يبقى هادئاً / يتمالك أعصابه | The golden rule of survival is to **stay calm**. |
| **stranded** | adj. | عالق / تائه بلا وسيلة عودة | The sailors were **stranded** on a tiny island for days. |
| **shipwreck** | n. | حطام سفينة / غرق سفينة | Only a few crates washed ashore after the **shipwreck**. |
| **wilderness** | n. | البرية / منطقة برية نائية | Surviving in the **wilderness** requires careful planning. |
| **expedition** | n. | رحلة استكشافية / بعثة | The polar **expedition** lasted for four harsh months. |
| **explorer** | n. | مستكشف | The famous **explorer** mapped unknown river routes. |
| **signal** | n. / v. | إشارة / يرسل إشارة | Use a mirror to send a light **signal** to planes. |
| **flare** | n. | شعلة ضوئية للاستغاثة | The captain fired a red **flare** into the night sky. |
| **supplies** | n. *(plural)* | إمدادات / مؤن (طعام وماء وأدوات) | They checked their food and water **supplies** daily. |
| **dehydration** | n. | الجفاف (نقص الماء الشديد بالجسم) | Drinking clean water prevents **dehydration** in heat. |
| **hypothermia** | n. | انخفاض حرارة الجسم الخطير | Wet clothes in icy winds can quickly cause **hypothermia**. |

---

## 2. المترادفات والمتضادات (Synonyms & Antonyms)
| الكلمة (Word) | المعنى | المرادف (Synonym) | المضاد (Antonym) |
| :--- | :--- | :--- | :--- |
| **courage** | الشجاعة | bravery / boldness / fearlessness | **fear** / cowardice (الخوف / الجبن) |
| **brave** | شجاع | courageous / fearless / bold | **cowardly** / afraid / fearful (جبان / خائف) |
| **survive** | ينجو / يعيش | stay alive / endure / pull through | **perish** / die (يهلك / يموت) |
| **safe** | آمن | secure / protected | **dangerous** / risky / unsafe (خطير) |
| **calm** | هادئ | peaceful / relaxed / composed | **panicked** / anxious / nervous (مذعور / قلق) |
| **strong** | قوي | powerful / tough / sturdy | **weak** / fragile (ضعيف) |
| **succeed** | ينجح | achieve / triumph / pass | **fail** / lose (يفشل) |

---

## 3. البادئات واللاحقات (Prefixes & Suffixes)
| البادئة / اللاحقة | الوظيفة اللغوية (Function) | أمثلة من الوحدة (Examples) |
| :--- | :--- | :--- |
| **`en-`** (Prefix) | تُحوِّل الاسم أو الصفة إلى **فعل** بمعنى «يجعل / يمنح» | **encourage** (يشجع ← من courage) — **endanger** (يعرّض للخطر) |
| **`dis-`** (Prefix) | تعطي **عكس معنى الفعل** | **discourage** (يثبط العزيمة ≠ encourage) — **disappear** (يختفي) |
| **`im-`** (Prefix) | تعطي **عكس الصفة** (غالباً قبل `p / m`) | **impossible** (مستحيل ≠ possible) — **impatient** (غير صبور) |
| **`un-`** (Prefix) | تعطي **عكس الصفة** | **unsafe** (غير آمن) — **unafraid** (غير خائف) — **unusual** (غير عادي) |
| **`-ous`** (Suffix) | تُكوِّن **صفة** من الاسم | **courageous** (شجاع) — **dangerous** (خطير) — **famous** (مشهور) |
| **`-er` / `-or`** (Suffix) | تُكوِّن **اسم الفاعل (الشخص)** من الفعل | **rescuer** (مُنقذ) — **explorer** (مستكشف) — **survivor** (ناجٍ) |
| **`-al`** (Suffix) | تُكوِّن **اسماً** من بعض الأفعال أو **صفة** من الاسم | **survival** (البقاء ← من survive) — **natural** (طبيعي) |
| **`-ation`** (Suffix) | تُكوِّن **اسماً مجرداً** من الفعل | **determination** (إصرار) — **inspiration** (إلهام) — **exploration** (استكشاف) |
| **`-ful`** (Suffix) | تُكوِّن **صفة** بمعنى «مليء بـ» | **helpful** (متعاون/مفيد) — **careful** (حريص) — **powerful** (قوي) |
| **`-less`** (Suffix) | تُكوِّن **صفة** بمعنى «بدون / عديم الـ» | **fearless** (بلا خوف/جسور) — **helpless** (عاجز) — **hopeless** (يائس) |

---

## 4. ملاحظات لغوية هامة وأفخاخ الامتحان (Important Language Notes)

1. **الفعل `survive` فعل متعدٍّ (Transitive) — لا يأخذ حرف جر `from` أبداً!**
   - خطأ شائع: ~~He survived **from** the shipwreck.~~ ❌
   - الصواب: **He survived the shipwreck.** ✅ *(نجا من غرق السفينة).*
   - وكذلك: *Few animals can **survive** extreme cold.* *(تستطيع النجاة من البرد القارس).*

2. **الفرق بين `succeed in` و `manage to`:**
   - **`succeed in + V-ing / noun`**: ينجح في...
     - *The hikers **succeeded in finding** fresh water.*
   - **`manage to + inf.`**: يتمكن من (بعد جهد أو صعوبة)...
     - *The hikers **managed to find** fresh water.*

3. **الفرق بين `fear` و `afraid of` و `frightened of`:**
   - **`fear`** (اسم بمعنى «الخوف» أو فعل بمعنى «يخشى» بدون `of`): *He overcame his **fear** of darkness. / Sailors **fear** violent storms.*
   - **`be afraid of + noun / V-ing`** (صفة: خائف من — ولا تأتي قبل الاسم مباشرة): *She isn't **afraid of** taking risks.*
   - **`be frightened of + noun / V-ing`** (صفة: مذعور/خائف من): *The child was **frightened of** the loud thunder.* (لاحظ: `a frightened child` صحيحة قبل الاسم، بخلاف `afraid`).

4. **الفرق بين `alone` و `lonely`:**
   - **`alone`** *(بمفرده — حالة جسدية/مكانية بدون أشخاص آخرين؛ ليست سلبية بالضرورة)*: *He sailed **alone** across the sea.*
   - **`lonely`** *(يشعر بالوحدة والحزن — شعور نفسي حتى لو كان بين ناس)*: *Being stranded on the island made him feel **lonely**.*

5. **الفرق بين `alive` و `live`:**
   - **`alive`** *(على قيد الحياة — صفة تأتي بعد أفعال مثل `be / stay / find / keep` ولا تسبق الاسم)*: *Rescuers found the climber **alive**.*
   - **`live`**:
     - فعل `/lɪv/` بمعنى «يعيش»: *They **live** near the coast.*
     - صفة `/laɪv/` قبل الاسم بمعنى «حي / بث مباشر»: *a **live** broadcast / **live** animals*.

6. **الفعل `rescue ... from` (ينقذ ... من):**
   - يأتي دائماً بحرف الجر **`from`**: *The coastguard **rescued** the sailors **from** the sinking ship.*

---

## 5. نظرة عامة على نصوص القراءة (Reading Overview: Real-Life Courage & Survival)
تدور نصوص القراءة في الوحدة حول **قصص واقعية لأبطال عاديين ومستكشفين** واجهوا ظروفاً قاسية — مثل **غرق سفينة (shipwreck)** أو **الضياع في البرية (wilderness)** أو **عاصفة ثلجية في رحلة استكشافية (expedition)** — ونجحوا في البقاء بفضل أربع قواعد ذهبية:
1. **الحفاظ على الهدوء (`Stay calm, don't panic`)**: الذعر يستهلك الطاقة ويؤدي لقرارات خاطئة.
2. **تأمين المأوى وحرارة الجسم (`Build a shelter & prevent hypothermia`)**: الاحتماء من الرياح والمطر والبرد القارس.
3. **ترشيد الماء والمؤن (`Save water & supplies to prevent dehydration`)**: الجسم لا يصمد طويلاً دون ماء نظيف.
4. **إرسال إشارات الاستغاثة (`Send a signal / fire a flare`)**: استخدام الشعلة الضوئية أو الدخان أو المرآة لجذب انتباه المنقذين (`rescuers`)، مع التسلح بالعزيمة (`determination`) والقدرة على التحمل (`endurance`).

---

## 6. مهارات المحادثة والكتابة (Dialogue & Paragraph Writing Tips)

### أولاً: عبارات مفيدة في سؤال المحادثة (Dialogue Expressions)
- **السؤال عن موقف صعب:** *What was the most challenging experience you've ever faced? / How did you stay calm?*
- **التعبير عن الإعجاب والتشجيع:** *That was really courageous of you! / You showed great bravery and determination!*
- **إسداء نصيحة للبقاء:** *If you ever get lost, you should stay calm and save your water supplies.*

### ثانياً: خطوات كتابة باراجراف (`A Story of Courage and Survival`) — 110 كلمة
1. **جملة افتتاحية جاذبة (Topic Sentence):** *Courage is not the absence of fear, but the determination to overcome it.*
2. **خلفية الموقف والخطر (Setting & Emergency):** حدّد أين ومتى وقع الخطر (*Last winter, a young explorer was stranded during a snowstorm in the wilderness*).
3. **خطوات البقاء بتسلسل زمني (`First`, `Next`, `Suddenly`, `Luckily`, `Finally`):** كيف حافظ على هدوئه (`stayed calm`)، بنى مأوى (`built a shelter`)، استخدم البوصلة وحقيبة الإسعافات (`compass & first-aid kit`)، وأطلق شعلة استغاثة (`fired a flare`).
4. **النهاية والدرس المستفاد (Conclusion & Moral):** وصول المنقذين (`rescuers`) والدروس المستفادة (*This inspiring story proves that staying calm and never giving up can save lives*).
MD;

        $mindmap = C::node(
            'e05-root',
            'Unit 9: Courage & Survival — الشجاعة والبقاء',
            'مفردات الشجاعة والبقاء والإنقاذ، المترادفات والمتضادات، البادئات واللاحقات، الملاحظات اللغوية، ومهارات القراءة والكتابة.',
            [
                C::node(
                    'e05-b1',
                    'مفردات الشجاعة والتحدي (Courage & Challenge)',
                    'الكلمات الأساسية التي تصف الشجاعة والإصرار والبطولة ومواجهة المخاطر.',
                    [
                        C::node('e05-b1-1', 'الشجاعة والبطولة', 'courage / courageous / bravery / brave / hero / heroic / inspire / inspiring.'),
                        C::node('e05-b1-2', 'التحدي والتحمل', 'challenge / challenging / overcome / determination / determined / endurance.'),
                        C::node('e05-b1-3', 'الخطر والهدوء', 'danger / dangerous / risk / risky / emergency / panic / stay calm.'),
                    ]
                ),
                C::node(
                    'e05-b2',
                    'مفردات البقاء والإنقاذ (Survival & Rescue)',
                    'الأدوات والبيئات القاسية والأخطار الصحية وعمليات الإنقاذ.',
                    [
                        C::node('e05-b2-1', 'أدوات النجاة والإشارة', 'shelter / compass / first-aid kit / supplies / signal / flare.'),
                        C::node('e05-b2-2', 'مواقف الاستكشاف والضياع', 'stranded / shipwreck / wilderness / expedition / explorer.'),
                        C::node('e05-b2-3', 'النجاة والأخطار الصحية', 'survive / survival / survivor / rescue / rescuer / dehydration / hypothermia.'),
                    ]
                ),
                C::node(
                    'e05-b3',
                    'المترادفات والمتضادات (Synonyms & Antonyms)',
                    'أهم أزواج الكلمات وعكسها المقررة في امتحانات الشهادة الإعدادية.',
                    [
                        C::node('e05-b3-1', 'الشجاعة والقوة', 'courage ≠ fear | brave ≠ cowardly | strong ≠ weak.'),
                        C::node('e05-b3-2', 'البقاء والأمان', 'survive ≠ perish (die) | safe ≠ dangerous (risky).'),
                        C::node('e05-b3-3', 'الهدوء والنجاح', 'calm ≠ panicked | succeed ≠ fail.'),
                    ]
                ),
                C::node(
                    'e05-b4',
                    'البادئات واللاحقات (Prefixes & Suffixes)',
                    'تحويل الكلمات بين الفعل والاسم والصفة وتكوين العكس.',
                    [
                        C::node('e05-b4-1', 'البادئات (en- / dis- / im- / un-)', 'encourage ≠ discourage | impossible | unsafe / unafraid.'),
                        C::node('e05-b4-2', 'لاحقات الصفات (-ous / -ful / -less)', 'courageous / dangerous | helpful / careful | fearless / helpless.'),
                        C::node('e05-b4-3', 'لاحقات الأسماء (-er/-or / -al / -ation)', 'rescuer / explorer / survivor | survival | determination / inspiration.'),
                    ]
                ),
                C::node(
                    'e05-b5',
                    'ملاحظات لغوية ومهارات (Notes & Skills)',
                    'أشهر أفخاخ حروف الجر والفروق اللغوية وكتابة قصة الشجاعة والبقاء.',
                    [
                        C::node('e05-b5-1', 'survive / manage / succeed / rescue', 'survive بلا حرف جر | succeed in + V-ing | manage to + inf. | rescue ... from.'),
                        C::node('e05-b5-2', 'alone/lonely & alive/live & fear', 'alone (وحده مكانياً) ≠ lonely (شعور بالوحدة) | alive ≠ live | fear / afraid of.'),
                        C::node('e05-b5-3', 'القراءة والكتابة (Reading & Writing)', '4 قواعد للبقاء: الهدوء، المأوى، الماء، الاستغاثة + روابط التسلسل في الباراجراف.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e05-q01',
                1,
                'The ability to face danger, pain, or fear without giving up is called ______.',
                [
                    'panic',
                    'courage',
                    'shipwreck',
                    'dehydration',
                ],
                1,
                'كلمة «courage» (الشجاعة) تعني القدرة على مواجهة الخطر أو الألم أو الخوف دون استسلام، أما panic فتعني الذعر.',
                'easy'
            ),
            C::mcq(
                'p3en-e05-q02',
                2,
                'Every explorer should carry a ______ containing bandages, antiseptics, and medicine for sudden injuries.',
                [
                    'first-aid kit',
                    'shipwreck',
                    'wilderness',
                    'compass',
                ],
                0,
                '«first-aid kit» هي حقيبة الإسعافات الأولية التي تحتوي على الضمادات والمطهرات والأدوية لحالات الإصابة الطارئة.',
                'easy'
            ),
            C::mcq(
                'p3en-e05-q03',
                3,
                'When you hike in a thick forest, a ______ helps you find north and stay on the right path.',
                [
                    'flare',
                    'shelter',
                    'compass',
                    'hero',
                ],
                2,
                'البوصلة «compass» هي الأداة التي تحدد الاتجاهات (الشمال والجنوب والشرق والغرب) عند السير في البرية أو الغابات.',
                'easy'
            ),
            C::mcq(
                'p3en-e05-q04',
                4,
                'Fortunately, all the sailors managed to ______ the violent storm at sea.',
                [
                    'survive from',
                    'survive of',
                    'survive with',
                    'survive',
                ],
                3,
                'الفعل «survive» (ينجو من) فعل متعدٍّ يأخذ المفعول به مباشرةً بدون أي حرف جر، فنقول «survive the storm» وليس «survive from».',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q05',
                5,
                'Walking for hours under the hot desert sun without drinking water can cause severe ______.',
                [
                    'dehydration',
                    'determination',
                    'inspiration',
                    'bravery',
                ],
                0,
                '«dehydration» (الجفاف) هو النقص الخطير للماء في الجسم نتيجة الحر الشديد وعدم شرب الماء الكافي.',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q06',
                6,
                'Falling into freezing water in winter can quickly lead to ______, a dangerous drop in body temperature.',
                [
                    'endurance',
                    'expedition',
                    'hypothermia',
                    'survival',
                ],
                2,
                '«hypothermia» هي حالة انخفاض درجة حرارة الجسم بشكل خطير بسبب البرد القارس أو البلل في طقس متجمد.',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q07',
                7,
                'After their boat broke down near the rocks, the fishermen were ______ on a tiny island for three days.',
                [
                    'inspiring',
                    'stranded',
                    'heroic',
                    'determined',
                ],
                1,
                'الصفة «stranded» تعني عالقاً في مكان بعيد دون وسيلة للمغادرة، وهو المعنى المناسب لبقائهم على جزيرة صغيرة بعد تعطل القارب.',
                'easy'
            ),
            C::mcq(
                'p3en-e05-q08',
                8,
                'At midnight, the captain fired a bright red ______ into the sky to show rescuers where the boat was.',
                [
                    'shelter',
                    'compass',
                    'challenge',
                    'flare',
                ],
                3,
                '«flare» هي الشعلة الضوئية للاستغاثة التي تُطلق في السماء لإرسال إشارة مرئية تجذب انتباه فرق الإنقاذ ليلاً.',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q09',
                9,
                'The antonym (opposite) of the adjective "brave" is ______.',
                [
                    'cowardly',
                    'courageous',
                    'fearless',
                    'heroic',
                ],
                0,
                'مضاد كلمة «brave» (شجاع) هو «cowardly» (جبان)، بينما الكلمات الأخرى كلها مرادفات للشجاعة والبطولة.',
                'easy'
            ),
            C::mcq(
                'p3en-e05-q10',
                10,
                'Which word is the antonym of "survive"?',
                [
                    'endure',
                    'overcome',
                    'perish',
                    'inspire',
                ],
                2,
                '«survive» تعني ينجو ويبقى حياً، ومضادها الصحيح هو «perish» (يهلك أو يموت).',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q11',
                11,
                'In an emergency, you should stay calm instead of feeling ______.',
                [
                    'peaceful',
                    'panicked',
                    'safe',
                    'determined',
                ],
                1,
                'مضاد «calm» (هادئ) هو «panicked» (مذعور / مصاب بالفزع)، وهو السلوك الذي يجب تجنبه في حالات الطوارئ.',
                'easy'
            ),
            C::mcq(
                'p3en-e05-q12',
                12,
                'We add the prefix "______" to the noun "courage" to form a verb meaning to give someone confidence and support.',
                [
                    'un-',
                    'im-',
                    'dis-',
                    'en-',
                ],
                3,
                'البادئة «en-» تُحوِّل الاسم «courage» (الشجاعة) إلى الفعل «encourage» بمعنى يشجع ويمنح الثقة.',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q13',
                13,
                'Harsh criticism can ______ young learners, while kind praise encourages them.',
                [
                    'discourage',
                    'rescue',
                    'overcome',
                    'inspire',
                ],
                0,
                'البادئة «dis-» تعطي عكس الفعل «encourage» لتصبح «discourage» بمعنى يُثبط العزيمة أو يُحبط.',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q14',
                14,
                'To form a noun referring to a person who stays alive after a disaster, we add the suffix "______" to "survive".',
                [
                    '-al',
                    '-ous',
                    '-or',
                    '-less',
                ],
                2,
                'اللاحقة «-or» تُضاف إلى الفعل «survive» (بعد حذف e) لتكوين اسم الفاعل «survivor» بمعنى الشخص الناجي.',
                'easy'
            ),
            C::mcq(
                'p3en-e05-q15',
                15,
                'Despite the freezing blizzard, the mountain team succeeded ______ reaching the rescue hut before dark.',
                [
                    'to',
                    'in',
                    'at',
                    'from',
                ],
                1,
                'الفعل «succeed» يتبعه حرف الجر «in» ثم «V-ing» أو اسم (succeeded in reaching)، بخلاف «manage» الذي يتبعه «to + inf.».',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q16',
                16,
                'Although the sailor lived ______ on the remote island for weeks, he stayed busy so he would not feel ______.',
                [
                    'lonely / alone',
                    'alone / alone',
                    'lonely / lonely',
                    'alone / lonely',
                ],
                3,
                '«alone» تصف البقاء بمفردك مكانياً دون أشخاص آخرين، أما «lonely» فتصف الشعور النفسي بالحزن والوحدة.',
                'hard'
            ),
            C::mcq(
                'p3en-e05-q17',
                17,
                'After a twelve-hour search in the snow, the rescue team happily found the missing boy still ______.',
                [
                    'alive',
                    'live',
                    'livingly',
                    'lively',
                ],
                0,
                'الصفة «alive» تعني «على قيد الحياة» وتأتي بعد أفعال مثل «find / stay / be» (found the boy alive).',
                'hard'
            ),
            C::mcq(
                'p3en-e05-q18',
                18,
                'With patience and daily training, Nadia was finally able to ______ her fear of deep water.',
                [
                    'panic',
                    'perish',
                    'overcome',
                    'risk',
                ],
                2,
                'الفعل «overcome» يعني يتغلب على أو يجتاز صعوبة أو خوفاً (overcome fear / overcome a challenge).',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q19',
                19,
                'Crossing the Sahara on foot tests a person\'s physical and mental ______ over many hard days.',
                [
                    'shipwreck',
                    'endurance',
                    'flare',
                    'emergency',
                ],
                1,
                '«endurance» تعني القدرة على التحمل والصمود البدني والذهني لفترات طويلة تحت ظروف قاسية.',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q20',
                20,
                'Before the heavy rain began, the scouts used branches and leaves to build a dry ______.',
                [
                    'compass',
                    'signal',
                    'risk',
                    'shelter',
                ],
                3,
                '«shelter» هو المأوى أو الملجأ الذي يحمي الشخص في البرية من المطر والرياح والبرد أو حرارة الشمس.',
                'easy'
            ),
            C::mcq(
                'p3en-e05-q21',
                21,
                'The brave coastguard rescued four tourists ______ the sinking ferry during the storm.',
                [
                    'from',
                    'to',
                    'in',
                    'by',
                ],
                0,
                'الفعل «rescue» (ينقذ) يتبعه دائماً حرف الجر «from» لبيان الخطر الذي أُنقِذ منه الشخص (rescue someone from danger).',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q22',
                22,
                'Climbing an icy peak without proper gear or supplies is an extremely ______ decision.',
                [
                    'danger',
                    'dangerously',
                    'dangerous',
                    'endanger',
                ],
                2,
                'نحتاج هنا إلى صفة تصف الاسم «decision»، والصفة من «danger» بإضافة اللاحقة «-ous» هي «dangerous» (خطير).',
                'hard'
            ),
            C::mcq(
                'p3en-e05-q23',
                23,
                'The scientific ______ to Antarctica carried months of food, warm tents, and medical supplies.',
                [
                    'dehydration',
                    'expedition',
                    'bravery',
                    'cowardice',
                ],
                1,
                '«expedition» هي الرحلة الاستكشافية أو البعثة العلمية المنظمة إلى منطقة نائية أو صعبة مثل القارة القطبية الجنوبية.',
                'medium'
            ),
            C::mcq(
                'p3en-e05-q24',
                24,
                'According to survival rules, what is the FIRST and most important step if you get stranded in the wilderness?',
                [
                    'Run quickly in any random direction until you get tired.',
                    'Throw away your supplies so your backpack feels lighter.',
                    'Drink all your water immediately in the first hour.',
                    'Stay calm, assess the danger, and plan for shelter and signalling.',
                ],
                3,
                'القاعدة الذهبية الأولى للبقاء في البرية هي الحفاظ على الهدوء وتقييم الموقف وتأمين المأوى وترشيد الماء وإرسال إشارات الاستغاثة.',
                'hard'
            ),
            C::tf(
                'p3en-e05-q25',
                25,
                'The verb "survive" must always be followed by the preposition "from", as in "He survived from the earthquake."',
                false,
                'عبارة خاطئة؛ لأن الفعل «survive» فعل متعدٍّ يأخذ المفعول مباشرة بدون حرف جر، والصواب: «He survived the earthquake».',
                'medium'
            ),
            C::tf(
                'p3en-e05-q26',
                26,
                '"Manage to" is followed by the base infinitive (manage to escape), whereas "succeed in" is followed by V-ing or a noun (succeed in escaping).',
                true,
                'عبارة صحيحة تماماً؛ نقول «manage to + inf.» ولكن «succeed in + V-ing / noun».',
                'easy'
            ),
            C::tf(
                'p3en-e05-q27',
                27,
                'Adding the prefix "dis-" turns "encourage" into its opposite "discourage", meaning to make someone lose confidence.',
                true,
                'عبارة صحيحة؛ فالفعل «encourage» (يشجع) عكسه «discourage» (يثبط العزيمة) باستبدال البادئة «en-» بـ «dis-».',
                'easy'
            ),
            C::tf(
                'p3en-e05-q28',
                28,
                'The words "alone" and "lonely" have the exact same meaning and can always replace each other in any sentence.',
                false,
                'عبارة خاطئة؛ «alone» تعني بمفرده جسدياً أو مكانياً دون شرط الحزن، بينما «lonely» تعني الشعور النفسي بالوحدة والوحشة.',
                'medium'
            ),
            C::tf(
                'p3en-e05-q29',
                29,
                'Dehydration happens when the body loses too much water, while hypothermia happens when body temperature drops dangerously low.',
                true,
                'عبارة صحيحة؛ «dehydration» هو الجفاف الناتج عن نقص الماء، و«hypothermia» هو الانخفاض الخطير في حرارة الجسم.',
                'medium'
            ),
            C::tf(
                'p3en-e05-q30',
                30,
                'When writing a paragraph titled "A Story of Courage and Survival", you should avoid sequencing words like "First", "Suddenly", and "Finally".',
                false,
                'عبارة خاطئة؛ بل يُستحسن استخدام روابط التسلسل الزمني مثل «First / Next / Suddenly / Luckily / Finally» لجعل القصة متماسكة ومشوقة.',
                'hard'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e05',
            'moe-p3-t2-en-e05',
            'Unit 9: مفردات ونصوص الشجاعة والبقاء (Courage & Survival Vocabulary)',
            'المفردات والقراءة',
            self::UNIT_TITLE,
            'PGWDdN3AmI4',
            66,
            'More English - Mai Magedy',
            $contentAr,
            $mindmap,
            $questions
        );
    }

    /**
     * Lesson 2 (e06): Unit 9 Grammar — Verb Patterns: Gerunds (V-ing) & Infinitives (to + inf.)
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson06Grammar(): array
    {
        $contentAr = <<<'MD'
## مقدمة: قواعد الأفعال في الوحدة التاسعة (Verb Patterns: `to + inf.` vs `V-ing`)
عندما يأتي **فعلان متتاليان** في جملة إنجليزية، فإن **الفعل الأول** هو الذي يحدد شكل **الفعل الثاني**:
1. إما أن يأخذ **`to + inf.`** *(المصدر مسبوقاً بـ to)*.
2. أو يأخذ **`V-ing`** *(الاسم المشتق من الفعل — Gerund)*.
3. أو يأخذ **مفعولاً + مصدر بدون `to`** *(bare infinitive)* أو **مفعولاً + `to + inf.`**.
4. وهناك أفعال خاصة **يتغير معناها بالكامل** حسب الصيغة التي تليها — وهي محور أسئلة التفوق في امتحان الصف الثالث الإعدادي!

---

## المجموعة الأولى (Group 1): أفعال يتبعها `to + inf.`
تُستخدم هذه الأفعال غالباً للتعبير عن **النية، القرار، الخطة، الوعد، التوقع، أو القدرة المستقبلية**:

| الفعل (Verb) | المعنى | الفعل (Verb) | المعنى |
| :--- | :--- | :--- | :--- |
| **decide** | يقرر | **manage** | يتمكن من |
| **want** | يريد | **afford** | يتحمل تكلفة |
| **hope** | يأمل | **choose** | يختار |
| **plan** | يخطط | **fail** | يفشل في |
| **promise** | يعد | **seem** | يبدو |
| **agree** | يوافق | **arrange** | يرتب لـ |
| **refuse** | يرفض | **prepare** | يستعد لـ |
| **offer** | يعرض | **threaten** | يهدد |
| **expect** | يتوقع | **wish** | يتمنى |
| **learn** | يتعلم | **would like / would love / would prefer** | يود / يحب / يفضل |

- **صيغة النفي (Negative):** نضع **`not`** قبل `to` مباشرة ← **`not to + inf.`**
  - *He **decided not to give up** despite the storm.* *(قرر ألا يستسلم رغم العاصفة).*
  - *She **promised not to tell** anyone the secret.* *(وعدت ألا تخبر أحداً بالسر).*
  - *They **managed to reach** the shore safely.* *(تمكنوا من الوصول إلى الشاطئ بأمان).*
  - *We can't **afford to buy** a new boat this year.* *(لا نستطيع تحمل تكلفة شراء قارب جديد).*

---

## المجموعة الثانية (Group 2): أفعال وتعبيرات يتبعها `V-ing (Gerund)`

### أولاً: الأفعال المتبوعة بـ `V-ing`
| الفعل (Verb) | المعنى | الفعل (Verb) | المعنى |
| :--- | :--- | :--- | :--- |
| **enjoy** | يستمتع بـ | **admit** | يعترف بـ |
| **avoid** | يتجنب | **deny** | ينكر |
| **finish** | ينهي | **imagine** | يتخيل |
| **suggest** | يقترح | **consider** | يفكر في |
| **mind** | يمانع | **risk** | يجازف بـ |
| **practise / practice** | يتدرب على | **delay** | يؤجل |
| **keep** | يستمر في | **recommend** | يوصي بـ |
| **miss** | يفتقد / يفوته | **fancy** | يشتهي / يرغب في |
| **spend (time / money)** | يقضي وقتاً / ينفق مالاً في | — | — |

### ثانياً: تعبيرات ثابتة وحروف جر يتبعها دائماً `V-ing`
- **تعبيرات شهيرة + `V-ing`**:
  - **`look forward to`** *(يتطلع بشوق إلى)* — **`can't help`** *(لا يستطيع أن يمنع نفسه من)*
  - **`can't stand`** *(لا يطيق)* — **`it's no use`** *(لا فائدة من)*
  - **`be worth`** *(يستحق)* — **`feel like`** *(يشعر برغبة في)* — **`be busy`** *(مشغول بـ)*
- **جميع حروف الجر (Prepositions) + `V-ing`**:
  - **`in / on / at / of / for / without / by / before / after / instead of / in addition to`** + **`V-ing`**
  - *They crossed the desert **without losing** hope.*
  - *Thank you **for helping** the stranded hikers.*
  - *I'm **looking forward to meeting** the brave rescuer.*
- **صيغة النفي (Negative):** نضع **`not`** قبل `V-ing` مباشرة ← **`not + V-ing`**
  - *He **admitted not telling** the truth.* *(اعترف بعدم قول الحقيقة).*
  - *I **regret not bringing** a spare compass.* *(أندم على عدم إحضار بوصلة احتياطية).*

---

## المجموعة الثالثة (Group 3): أفعال تقبل `to + inf.` أو `V-ing` (دون تغير يُذكر في المعنى)
- الأفعال: **`start` — `begin` — `continue` — `like` — `love` — `hate` — `prefer`**
  - *It **started to rain**.* = *It **started raining**.* *(كلاهما صحيح).*
  - *I **love reading** adventure books.* ≈ *I **love to read** adventure books.*
- **تنبيه هام جداً (فخ `would`)**:
  - بمجرد وجود **`would`** قبل `like / love / hate / prefer` (مثل `I'd like / I'd love / I'd prefer`) نستخدم **`to + inf.` فقط**!
  - ✅ *I'd love **to join** your expedition.*
  - ❌ ~~I'd love **joining** your expedition.~~
- **ملاحظة إضافية**: إذا جاء الفعل `start / begin / continue` في زمن مستمر (`is starting`) نستخدم **`to + inf.`** لمنع تكرار `ing`: *It is **starting to snow**.* ✅

---

## المجموعة الرابعة (Group 4): أفعال **يتغير معناها تماماً** بين `to + inf.` و `V-ing`
هذا الجدول هو **أهم جدول في امتحان الوحدة التاسعة**:

| الفعل | `+ to + inf.` (المعنى والمثال) | `+ V-ing` (المعنى والمثال) |
| :--- | :--- | :--- |
| **`stop`** | **يتوقف (عن نشاط) لكي يفعل شيئاً آخر (غرض)**<br>*We **stopped to drink** some water.* *(توقفنا عن المشي لكي نشرب).* | **يتوقف تماماً / يُقلع عن فعل الشيء**<br>*He **stopped smoking** last year.* *(أقلع عن التدخين).* |
| **`remember`** | **يتذكر أن يفعل واجباً (لم يفعله بعد)**<br>*Please **remember to pack** a torch.* *(تذكر أن تحزم كشافاً).* | **يتذكر ذكرى حدث وقع بالفعل في الماضي**<br>*I **remember seeing** that mountain as a child.* *(أتذكر أنني رأيت ذلك الجبل).* |
| **`forget`** | **ينسى أن يفعل شيئاً مطلوباً (فلم يفعله)**<br>*I **forgot to lock** the tent.* *(نسيت أن أغلق الخيمة).* | **ينسى حدثاً وقع بالفعل في الماضي (غالباً مع `never`)**<br>*I'll never **forget surviving** that storm.* *(لن أنسى أبداً نجاتي من تلك العاصفة).* |
| **`regret`** | **يأسف لإعلان خبر سيئ الآن** *(مع `tell / inform / say`)*<br>*We **regret to inform** you that the trip is cancelled.* | **يندم على فعل ارتكبه في الماضي**<br>*He **regrets ignoring** the weather warning.* *(يندم على تجاهله التحذير).* |
| **`try`** | **يحاول ويبذل مجهوداً لتحقيق هدف صعب**<br>*She **tried to climb** the steep cliff.* *(حاولت جاهدةً التسلق).* | **يُجرِّب شيئاً كحل أو تجربة ليرى النتيجة**<br>*If the engine won't start, **try pushing** the boat.* *(جرّب دفع القارب كحل).* |

---

## المجموعة الخامسة (Group 5): أفعال مع المفعول (`obj + bare inf.` vs `obj + to + inf.`)

### أولاً: `object + bare infinitive` *(المصدر بدون `to`)*
1. **`make + object + inf.`** *(يجعل / يُجبر)*: *The cold wind **made us shiver**.* ✅ (وليس ~~to shiver~~ ❌)
2. **`let + object + inf.`** *(يسمح / يدع)*: *Don't **let fear stop** you.* ✅
3. **`help + object + (to) + inf.`** *(يساعد — يجوز المصدر بـ `to` أو بدونها)*: *He **helped me (to) build** the shelter.* ✅
- **فخ المبني للمجهول (Passive Trap!):**
  - الفعل **`make`** عند تحويله للمجهول **`be made`** يأخذ **`to + inf.`** وجوباً!
  - *Active:* The leader **made them wait**. → *Passive:* They **were made to wait**. ✅
  - أما **`let`** فيُستبدل في المجهول بـ **`be allowed to + inf.`**: *We **were allowed to leave**.* ✅

### ثانياً: `object + to + inf.` *(المفعول + `to` + المصدر)*
- الأفعال: **`advise` (ينصح) — `encourage` (يشجع) — `allow` (يسمح) — `permit` (يأذن) — `warn` (يحذر) — `tell` (يخبر/يأمر) — `ask` (يطلب) — `force` (يجبر)**
  - *My teacher **encouraged me to try** again.*
  - *The rescuer **warned us not to panic**.* *(لاحظ النفي: `not to + inf.`)*

---

## 6. أشهر أفخاخ امتحان الصف الثالث الإعدادي (Top Exam Traps)

1. **فخ `look forward to`**: حرف `to` هنا **حرف جر أصلي** وليس `to` المصدرية، لذلك يتبعه **`V-ing`** أو اسم:
   - *I look forward to **hearing** from you.* ✅ *(وليس ~~to hear~~ ❌)*.
2. **فخ `advise / allow / permit / recommend` (بمفعول vs بدون مفعول)**:
   - **بدون مفعول** ← **`V-ing`**: *The guide **advised taking** a compass.* ✅
   - **بوجود مفعول** ← **`obj + to + inf.`**: *The guide **advised us to take** a compass.* ✅
3. **فخ الفعل `suggest`**:
   - يأخذ **`V-ing`**: *He **suggested making** a fire.* ✅
   - أو **`that + فاعل + (should) + مصدر بدون s/ed`**: *He **suggested that Ali (should) take** a map.* ✅
   - **ممنوع نهائياً** وضع `obj + to + inf.` بعد `suggest`! ← ~~He suggested me to take a map.~~ ❌
4. **ملخص سريع للحل في سؤال التصحيح (`Correct the word in brackets`)**:
   - انظر أولاً للفعل أو التعبير الذي يسبق القوس مباشرةً.
   - هل يوجد `would`؟ ← `to + inf.` فوراً.
   - هل يوجد حرف جر (بما في ذلك `look forward to`)؟ ← `V-ing` فوراً.
   - هل الفعل من مجموعة تغير المعنى (`stop / remember / forget / regret / try`)؟ ← اقرأ سياق الجملة لتحديد: **ماضٍ/إقلاع/تجربة (`V-ing`)** أم **غرض/مهمة لم تتم/خبر حالي/مجهود (`to + inf.`)**.
MD;

        $mindmap = C::node(
            'e06-root',
            'Unit 9 Grammar: Gerunds (V-ing) & Infinitives (to + inf.)',
            'القواعد الكاملة لأنماط الأفعال: ما يتبعه (to + inf.)، وما يتبعه (V-ing)، والأفعال متغيرة المعنى، وأفعال المفعول، وأشهر أفخاخ الامتحان.',
            [
                C::node(
                    'e06-b1',
                    'أفعال يتبعها (to + inf.)',
                    'أفعال القرار والنية والوعد والقدرة وصيغة النفي الخاصة بها.',
                    [
                        C::node('e06-b1-1', 'القرارات والخطط', 'decide / want / hope / plan / choose / arrange / prepare / wish + to + inf.'),
                        C::node('e06-b1-2', 'الوعود والقدرة والتوقع', 'promise / agree / refuse / offer / expect / learn / manage / afford / fail / seem / threaten.'),
                        C::node('e06-b1-3', 'النفي و would', 'النفي: not to + inf. (decided not to go) | would like/love/prefer + to + inf. دائماً.'),
                    ]
                ),
                C::node(
                    'e06-b2',
                    'أفعال وتعبيرات يتبعها (V-ing)',
                    'الأفعال والتعبيرات الثابتة وحروف الجر المتبوعة بـ Gerund.',
                    [
                        C::node('e06-b2-1', 'أفعال شهيرة + V-ing', 'enjoy / avoid / finish / suggest / mind / practise / keep / miss / admit / deny / imagine / consider / risk / delay / recommend / fancy.'),
                        C::node('e06-b2-2', 'تعبيرات ثابتة + V-ing', 'look forward to / can\'t help / can\'t stand / it\'s no use / be worth / feel like / be busy / spend (time/money).'),
                        C::node('e06-b2-3', 'حروف الجر والنفي', 'بعد كل حروف الجر (in/on/at/of/for/without/by/before/after) + V-ing | النفي: not + V-ing.'),
                    ]
                ),
                C::node(
                    'e06-b3',
                    'أفعال تقبل الصيغتين بنفس المعنى',
                    'أفعال البداية والاستمرار والمشاعر وشرط التحذير مع would.',
                    [
                        C::node('e06-b3-1', 'البداية والاستمرار', 'start / begin / continue تقبل to + inf. أو V-ing بنفس المعنى تقريباً.'),
                        C::node('e06-b3-2', 'المشاعر والتفضيل', 'like / love / hate / prefer تقبل الصيغتين في العموم دون فرق كبير.'),
                        C::node('e06-b3-3', 'فخ would الخطير', 'مع would (I\'d like / I\'d love / I\'d prefer) نستخدم to + inf. فقط وممنوع V-ing!'),
                    ]
                ),
                C::node(
                    'e06-b4',
                    'أفعال يتغير معناها تماماً',
                    'أهم 5 أفعال يتبدل معناها بالكامل حسب الصيغة التالية لها.',
                    [
                        C::node('e06-b4-1', 'stop (الغرض ≠ الإقلاع)', 'stop to inf. (توقف لكي يفعل) ≠ stop V-ing (أقلع وتوقف عن فعل الشيء).'),
                        C::node('e06-b4-2', 'remember & forget', '+ to inf. (مهمة لم تتم بعد) ≠ + V-ing (ذكرى فعل تم بالفعل في الماضي).'),
                        C::node('e06-b4-3', 'regret & try', 'regret to inf. (أسف لخبر حالي) ≠ regret V-ing (ندم على ماضٍ) | try to inf. (مجهود) ≠ try V-ing (تجربة حل).'),
                    ]
                ),
                C::node(
                    'e06-b5',
                    'المفعول + المصدر وأفخاخ الامتحان',
                    'الفرق بين المصدر بدون to والمصدر بـ to مع المفعول وأفخاخ 3 إعدادي.',
                    [
                        C::node('e06-b5-1', 'make / let / help + obj', 'make / let + obj + bare inf. | help + obj + (to) inf. | المجهول: be made to + inf.'),
                        C::node('e06-b5-2', 'أفعال + obj + to + inf.', 'advise / encourage / allow / permit / warn / tell / ask / force + obj + to + inf.'),
                        C::node('e06-b5-3', 'أهم 3 أفخاخ امتحانية', 'look forward to + V-ing | advise + V-ing (بلا مفعول) ≠ advise + obj + to inf. | suggest + V-ing / that + subj + inf.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e06-q01',
                1,
                'After checking the dark clouds, the hikers decided ______ a shelter before sunset.',
                [
                    'building',
                    'build',
                    'to build',
                    'built',
                ],
                2,
                'الفعل «decide» (يقرر) من أفعال المجموعة الأولى التي يتبعها دائماً «to + inf.»، لذا الصواب «to build».',
                'easy'
            ),
            C::mcq(
                'p3en-e06-q02',
                2,
                'Experienced mountain climbers always avoid ______ in heavy fog without a compass.',
                [
                    'walking',
                    'to walk',
                    'walk',
                    'walked',
                ],
                0,
                'الفعل «avoid» (يتجنب) يتبعه دائماً «V-ing» (Gerund)، ولا يأخذ «to + inf.» أبداً، لذا الصواب «walking».',
                'easy'
            ),
            C::mcq(
                'p3en-e06-q03',
                3,
                'Do you enjoy ______ true stories about brave explorers and survival heroes?',
                [
                    'to read',
                    'reading',
                    'read',
                    'reads',
                ],
                1,
                'الفعل «enjoy» (يستمتع بـ) يتبعه دائماً «V-ing»، فنقول «enjoy reading».',
                'easy'
            ),
            C::mcq(
                'p3en-e06-q04',
                4,
                'Omar promised ______ anyone about the surprise rescue drill at school.',
                [
                    'to not tell',
                    'not telling',
                    'don\'t tell',
                    'not to tell',
                ],
                3,
                'الفعل «promise» يأخذ «to + inf.»، وعند النفي نضع «not» قبل «to» مباشرة فتصبح الصيغة الصحيحة «not to tell».',
                'easy'
            ),
            C::mcq(
                'p3en-e06-q05',
                5,
                'All the students are looking forward to ______ the documentary about Antarctic survival.',
                [
                    'watching',
                    'watch',
                    'watched',
                    'be watch',
                ],
                0,
                'في التعبير «look forward to» تُعد كلمة «to» حرف جر أصلياً، ولذلك يأتي بعدها دائماً «V-ing» ← «looking forward to watching».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q06',
                6,
                'I\'d love ______ the desert camping expedition next spring if my parents agree.',
                [
                    'joining',
                    'join',
                    'to join',
                    'joined',
                ],
                2,
                'مع وجود «would» قبل أفعال المشاعر (would love / would like / would prefer) نستخدم «to + inf.» فقط، وممنوع استخدام V-ing.',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q07',
                7,
                'After injuring his back, the porter had to stop ______ heavy backpacks for six months.',
                [
                    'to carry',
                    'carrying',
                    'carry',
                    'carried',
                ],
                1,
                'المعنى هنا «التوقف والامتناع عن فعل الشيء» بسبب الإصابة، لذلك نستخدم «stop + V-ing» ← «stop carrying».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q08',
                8,
                'Halfway up the mountain, the explorers stopped ______ some water and check their map.',
                [
                    'drinking',
                    'drank',
                    'drink',
                    'to drink',
                ],
                3,
                'المعنى هنا أنهم توقفوا عن التسلق «لكي يشربوا الماء» (بيان الغرض)، ولذلك نستخدم «stop + to + inf.» ← «stopped to drink».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q09',
                9,
                'Please remember ______ your first-aid kit before you leave for the mountain camp tomorrow.',
                [
                    'to pack',
                    'packing',
                    'packed',
                    'pack',
                ],
                0,
                'المهمة لم تحدث بعد (تذكير بواجب مستقبلي قبل السفر)، ولذلك نستخدم «remember + to + inf.» ← «remember to pack».',
                'hard'
            ),
            C::mcq(
                'p3en-e06-q10',
                10,
                'I clearly remember ______ my first compass from my grandfather when I was ten years old.',
                [
                    'to receive',
                    'receive',
                    'receiving',
                    'received',
                ],
                2,
                'الجملة تصف ذكرى لحدث وقع بالفعل في الماضي (عندما كان عمره عشر سنوات)، لذا نستخدم «remember + V-ing» ← «remember receiving».',
                'hard'
            ),
            C::mcq(
                'p3en-e06-q11',
                11,
                'Oh no! I forgot ______ extra batteries for the flashlight, so now we are stuck in the dark.',
                [
                    'bringing',
                    'to bring',
                    'bring',
                    'brought',
                ],
                1,
                'المتحدث نسي أن يقوم بالمهمة فلم يُحضر البطاريات بالفعل، ولذلك نستخدم «forget + to + inf.» ← «forgot to bring».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q12',
                12,
                'We regret ______ you that tomorrow\'s sailing trip has been cancelled due to high waves.',
                [
                    'informing',
                    'inform',
                    'informed',
                    'to inform',
                ],
                3,
                'عند الاعتذار لإعلان خبر سيئ الآن (مع أفعال مثل inform / tell / say) نستخدم «regret + to + inf.» ← «regret to inform».',
                'hard'
            ),
            C::mcq(
                'p3en-e06-q13',
                13,
                'Sami deeply regrets ______ the weather warning before sailing out alone yesterday.',
                [
                    'ignoring',
                    'to ignore',
                    'ignore',
                    'ignored',
                ],
                0,
                'المعنى هنا «الندم على فعل خاطئ ارتُكب بالفعل في الماضي»، ولذلك نستخدم «regret + V-ing» ← «regrets ignoring».',
                'hard'
            ),
            C::mcq(
                'p3en-e06-q14',
                14,
                'If the wet matches don\'t light, try ______ two dry sticks together to make sparks.',
                [
                    'rub',
                    'rubbed',
                    'rubbing',
                    'to rubbing',
                ],
                2,
                'عند اقتراح «تجربة شيء كحل» لنرى إن كان سيعمل نستخدم «try + V-ing» ← «try rubbing».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q15',
                15,
                'The rescue leader advised all the campers ______ calm and save their drinking water.',
                [
                    'staying',
                    'to stay',
                    'stay',
                    'stayed',
                ],
                1,
                'الفعل «advise» عند وجود مفعول بعده (all the campers) يتبعه دائماً «to + inf.» ← «advised all the campers to stay».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q16',
                16,
                'The official survival guide strongly advises ______ a whistle and a signal mirror in your backpack.',
                [
                    'to carry',
                    'carry',
                    'carried',
                    'carrying',
                ],
                3,
                'انتبه للفخ! الفعل «advise» هنا جاء **بدون مفعول** بعده مباشرةً، ولذلك يتبعه «V-ing» ← «advises carrying».',
                'hard'
            ),
            C::mcq(
                'p3en-e06-q17',
                17,
                'The icy mountain wind made the stranded hikers ______ for hours inside the cave.',
                [
                    'shiver',
                    'to shiver',
                    'shivering',
                    'shivered',
                ],
                0,
                'في المبني للمعلوم يتبع الفعل «make + مفعول» المصدر بدون «to» (bare infinitive) ← «made the stranded hikers shiver».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q18',
                18,
                'During the emergency safety drill, all students were made ______ the building in two minutes.',
                [
                    'leave',
                    'leaving',
                    'to leave',
                    'left',
                ],
                2,
                'فخ المبني للمجهول! عند بناء الفعل «make» للمجهول (be made) نعيد «to» قبل المصدر وجوباً ← «were made to leave».',
                'hard'
            ),
            C::mcq(
                'p3en-e06-q19',
                19,
                'The brave rescuer refused to let fear ______ him from saving the trapped child.',
                [
                    'to stop',
                    'stop',
                    'stopping',
                    'stopped',
                ],
                1,
                'الفعل «let + مفعول» يتبعه دائماً المصدر بدون «to» ← «let fear stop».',
                'easy'
            ),
            C::mcq(
                'p3en-e06-q20',
                20,
                'The determined team crossed the rocky valley without ______ a single complaint.',
                [
                    'make',
                    'to make',
                    'made',
                    'making',
                ],
                3,
                'بعد جميع حروف الجر ومنها «without» نستخدم دائماً «V-ing» ← «without making».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q21',
                21,
                'When I heard how she survived three nights in the snow, I couldn\'t help ______ her bravery.',
                [
                    'admiring',
                    'to admire',
                    'admire',
                    'admired',
                ],
                0,
                'التعبير «can\'t help / couldn\'t help» (لا يستطيع أن يمنع نفسه من) يتبعه دائماً «V-ing» ← «couldn\'t help admiring».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q22',
                22,
                'The young climber honestly admitted ______ the safety instructions before the trip.',
                [
                    'not to read',
                    'to not reading',
                    'not reading',
                    'didn\'t read',
                ],
                2,
                'الفعل «admit» يتبعه «V-ing»، وصيغة النفي للـ Gerund هي وضع «not» قبله مباشرة ← «admitted not reading».',
                'medium'
            ),
            C::mcq(
                'p3en-e06-q23',
                23,
                'Karim suggested ______ a signal fire on the beach so passing ships could see the smoke.',
                [
                    'to light',
                    'lighting',
                    'light',
                    'lit',
                ],
                1,
                'الفعل «suggest» (يقترح) يتبعه «V-ing» مباشرةً ← «suggested lighting»، ولا يتبعه «to + inf.» أبداً.',
                'easy'
            ),
            C::mcq(
                'p3en-e06-q24',
                24,
                'As the waves grew higher, the captain suggested that every passenger ______ a life jacket immediately.',
                [
                    'wearing',
                    'to wear',
                    'wore',
                    'wear',
                ],
                3,
                'قاعدة امتحانية دقيقة: بعد «suggest that + فاعل» نستخدم المصدر بدون إضافات (أو should + inf.) حتى مع الفاعل المفرد ← «suggested that every passenger wear».',
                'hard'
            ),
            C::tf(
                'p3en-e06-q25',
                25,
                'After "would like", "would love", and "would prefer", we can freely use either "to + inf." or "V-ing".',
                false,
                'عبارة خاطئة؛ بمجرد وجود «would» قبل like / love / prefer يجب استخدام «to + inf.» فقط، ولا يجوز استخدام V-ing.',
                'easy'
            ),
            C::tf(
                'p3en-e06-q26',
                26,
                'In the expression "look forward to", the word "to" is a preposition, so it must be followed by V-ing or a noun.',
                true,
                'عبارة صحيحة؛ لأن «to» في «look forward to» حرف جر أصلي، لذلك يأتي بعدها V-ing أو اسم (looking forward to seeing you).',
                'easy'
            ),
            C::tf(
                'p3en-e06-q27',
                27,
                '"We stopped to drink" means we paused another activity in order to drink, whereas "We stopped drinking" means we quit drinking.',
                true,
                'عبارة صحيحة تماماً؛ «stop + to + inf.» تفيد التوقف لغرض معين، بينما «stop + V-ing» تفيد الإقلاع أو التوقف عن الفعل نفسه.',
                'medium'
            ),
            C::tf(
                'p3en-e06-q28',
                28,
                'The active sentence "The coach made the players to run around the track" is grammatically correct.',
                false,
                'عبارة خاطئة؛ لأن الفعل «make + مفعول» في المبني للمعلوم يأخذ المصدر بدون «to» (made the players run)، وتظهر «to» فقط في المبني للمجهول (were made to run).',
                'medium'
            ),
            C::tf(
                'p3en-e06-q29',
                29,
                'Verbs like "advise", "allow", and "permit" take V-ing when there is no object, but take "object + to + inf." when an object is mentioned.',
                true,
                'عبارة صحيحة؛ نقول «advise taking a map» بدون مفعول، ونقول «advise us to take a map» عند وجود مفعول.',
                'hard'
            ),
            C::tf(
                'p3en-e06-q30',
                30,
                'The sentence "She suggested me to take a compass" is a correct grammatical pattern in English.',
                false,
                'عبارة خاطئة؛ الفعل «suggest» لا يُتبع أبداً بـ «مفعول + to + inf.»، والصواب: «She suggested taking a compass» أو «She suggested that I take a compass».',
                'hard'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e06',
            'moe-p3-t2-en-e06',
            'Unit 9: قواعد الأفعال (Gerunds V-ing & Infinitives to + inf.)',
            'القواعد اللغوية',
            self::UNIT_TITLE,
            'ultPo5vlEeU',
            47,
            'English with Yasmina',
            $contentAr,
            $mindmap,
            $questions
        );
    }
}
