<?php

namespace App\Support\Ministry\Prep3Term2English;

use App\Support\Ministry\Prep3Term2EnglishCatalog as C;

/**
 * Unit 7 of Egyptian MOE 3rd Preparatory Term 2 English (2026 New Curriculum):
 * Unit 7: Sports — الرياضة
 *  - E01: مفردات ونصوص الرياضة (Sports Vocabulary & Reading)
 *  - E02: قواعد عادات الماضي (Used to / Past Habits)
 */
final class Unit7SportsData
{
    private const UNIT_TITLE = 'Unit 7: Sports — الرياضة';

    /**
     * @return list<array{lesson: array<string, mixed>, exam: array<string, mixed>}>
     */
    public static function bundles(): array
    {
        return [
            self::lesson01VocabularyAndReading(),
            self::lesson02GrammarUsedTo(),
        ];
    }

    /**
     * Lesson E01: Unit 7 — Sports Vocabulary, Word Study, Language Notes, Reading & Writing Skills.
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson01VocabularyAndReading(): array
    {
        $contentAr = <<<'MD'
## أولاً: المفردات الأساسية للرياضة وتاريخها (Key Vocabulary — Sports & History of Sports)

### 1. الأشخاص والمنشآت والبطولات (People, Places & Competitions)
| Word (الكلمة) | Part of Speech | Meaning in Arabic (المعنى) | Example (مثال تطبيقي) |
| :--- | :--- | :--- | :--- |
| **athlete** | n. | رياضي / لاعب ألعاب قوى | Every **athlete** dreams of representing Egypt at the Olympics. |
| **athletics** | n. (singular verb) | ألعاب القوى (الجري والوثب والرمي) | **Athletics** is one of the oldest sports in human history. |
| **tournament** | n. | دورة / بطولة رياضية (بمباريات متتابعة) | Egypt hosted a major international squash **tournament**. |
| **championship** | n. | بطولة (للفوز بلقب البطل) | Our team worked hard to win the African **championship**. |
| **stadium** | n. | استاد / ملعب رياضي كبير | Cairo International **Stadium** was full of excited fans. |
| **referee** | n. | حَكَم المباراة | The **referee** blew his whistle to end the match. |
| **coach** | n. / v. | مدرب رياضي / يُدرّب | The **coach** gave the players clear instructions at half-time. |
| **opponent** | n. | خصم / منافس في مباراة | Always respect your **opponent**, whether you win or lose. |
| **spectator** | n. | متفرج / مشاهد في المدرجات | Thousands of **spectators** cheered during the final race. |
| **medal** | n. | ميدالية (ذهبية / فضية / برونزية) | Feryal Abdelaziz won a gold **medal** in Tokyo. |
| **trophy** | n. | كأس البطولة / درع الفوز | The captain lifted the shining **trophy** high above his head. |
| **record** | n. | رقم قياسي | He set a new Olympic **record** in modern pentathlon. |

### 2. الصفات البدنية والقيم الرياضية وعائلة كلمة Compete (Fitness, Values & Word Family)
| Word (الكلمة) | Part of Speech | Meaning in Arabic (المعنى) | Example (مثال تطبيقي) |
| :--- | :--- | :--- | :--- |
| **fitness** | n. | اللياقة البدنية | Regular exercise improves your physical **fitness**. |
| **stamina** | n. | قوة التحمّل البدني | Long-distance runners need great **stamina** to finish the race. |
| **teamwork** | n. | العمل الجماعي / روح الفريق | **Teamwork** is the secret behind every successful football club. |
| **sportsmanship** | n. | الروح الرياضية | Shaking hands after defeat shows true **sportsmanship**. |
| **discipline** | n. | الانضباط والالتزام | Reaching the top requires strict daily **discipline**. |
| **compete** | v. | يتنافس | Over 10,000 athletes **compete** in the Summer Olympics. |
| **competition** | n. | مسابقة / منافسة | She entered a national swimming **competition**. |
| **competitor** | n. | متسابق / منافس | Each **competitor** must follow the official rules. |
| **competitive** | adj. | تنافسي / محب للمنافسة | Squash is a fast and highly **competitive** sport. |

### 3. أنواع الرياضات والتعبيرات والأفعال المركبة (Sports Types, Collocations & Phrasal Verbs)
- **أنواع الرياضات التاريخية والحديثة**:
  - **ancient Olympics** (الألعاب الأولمبية القديمة) | **martial arts** (فنون القتال: الجودو والكاراتيه والتايكوندو)
  - **gymnastics** (الجمباز — تُعامل معاملة المفرد: *Gymnastics **is** exciting*)
  - **fencing** (المبارزة بالسيف) | **rowing** (التجديف) | **archery** (الرماية بالقوس والسهم) | **squash** (الإسكواش)
- **أهم التعبيرات والأفعال المركبة (Phrasal Verbs & Expressions)**:
  - **set a record** (يسجل رقمًا قياسيًا جديدًا) / **break a record** (يحطم رقمًا قياسيًا قائمًا)
  - **warm up** (يقوم بالإحماء / التسخين قبل التمرين لتجنب الإصابات)
  - **work out** (يتدرب بدنيًا في النادي أو الجيم)
  - **take part in** (= participate in — يشارك في بطولة أو نشاط)
  - **give up** (يستسلم / يتوقف عن المحاولة)
  - **cheer on** (يشجع لاعبًا أو فريقًا بالهتاف)
  - **keep fit** (يحافظ على لياقته البدنية)

---

## ثانيًا: المترادفات والمتضادات (Synonyms & Antonyms)

| Word (الكلمة) | Meaning (المعنى) | Synonym (المرادف) | Antonym (المضاد) |
| :--- | :--- | :--- | :--- |
| **ancient** | قديم جدًا / أثري | very old / antique | **modern** / new (حديث) |
| **victory** | انتصار / فوز | win / triumph / success | **defeat** / loss (هزيمة / خسارة) |
| **active** | نشيط / حيوي | energetic / lively | **lazy** / inactive (كسول / خامل) |
| **individual** | فردي | personal / solo | **team** / collective (جماعي) |
| **amateur** | هاوٍ (غير محترف) | non-professional / hobbyist | **professional** / pro (محترف) |
| **brave** | شجاع | courageous / fearless | **cowardly** / fearful (جبان) |
| **fit** | لائق بدنيًا | healthy / in shape | **unfit** / unhealthy (غير لائق) |
| **famous** | مشهور | well-known / renowned | **unknown** (غير معروف) |

---

## ثالثًا: البادئات واللاحقات (Prefixes & Suffixes)

| Affix (البادئة / اللاحقة) | Function (الوظيفة) | Examples (أمثلة من الوحدة) |
| :--- | :--- | :--- |
| **-ist** (suffix) | تُكوّن اسم الشخص الذي يمارس رياضة أو نشاطًا | cycle → **cyclist** (راكب دراجات)، final → **finalist** (متأهل للنهائي)، medal → **medallist** |
| **-er / -or** (suffix) | تُكوّن اسم الفاعل (الشخص القائم بالفعل) | run → **runner**، play → **player**، compete → **competitor**، spectate → **spectator** |
| **-ship** (suffix) | تُكوّن اسمًا يدل على حالة أو صفة أو لقب | champion → **championship** (بطولة)، sportsman → **sportsmanship** (روح رياضية) |
| **-ion** (suffix) | تحوّل الفعل إلى اسم (Noun) | compete → **competition** (مسابقة)، celebrate → **celebration** (احتفال) |
| **-ive** (suffix) | تحوّل الفعل/الاسم إلى صفة (Adjective) | compete → **competitive** (تنافسي)، act → **active** (نشيط)، support → **supportive** |
| **un-** (prefix) | تُعطي عكس الصفة (النفي) | fit → **unfit** (غير لائق)، fair → **unfair** (غير عادل)، successful → **unsuccessful** |
| **in-** (prefix) | تُعطي عكس الصفة (النفي) | active → **inactive** (خامل)، correct → **incorrect**، credible → **incredible** (مذهل) |
| **dis-** (prefix) | تُعطي عكس الفعل أو الصفة | qualify → **disqualify** (يستبعد من المنافسة)، agree → **disagree**، honest → **dishonest** |
| **re-** (prefix) | تعني التكرار أو فعل الشيء مرة أخرى (again) | play → **replay** (يعيد المباراة/اللقطة)، start → **restart**، build → **rebuild** |

> **فخ امتحاني مهم**: كلمة **discipline** (انضباط) تبدأ بـ `dis-` لكنها ليست بادئة نفي هنا، بل جزء أصيل من الكلمة، عكس **disqualify** (يستبعد) و**disagree** (يعارض).

---

## رابعًا: ملاحظات لغوية هامة جدًا للامتحان (Important Language Notes)

### 1. الأفعال `play` / `do` / `go` مع الرياضات
| الفعل | القاعدة والاستخدام | أمثلة منهجية |
| :--- | :--- | :--- |
| **play** | يُستخدم مع الألعاب التي بها **كرة** أو **مضرب** أو الألعاب التنافسية الجماعية وألعاب الطاولة | **play** football / tennis / **squash** / basketball / volleyball / handball / chess |
| **do** | يُستخدم مع **فنون القتال** والتمارين الفردية بدون كرة والجمباز وألعاب القوى | **do** judo / karate / kung fu / **gymnastics** / **athletics** / archery / exercise |
| **go** | يُستخدم مع الأنشطة والرياضات التي تنتهي بـ **`-ing`** (غالبًا حركة خارجية) | **go** swimming / running / cycling / diving / **rowing** / sailing / jogging |

- **مثال تطبيقي**: *Omar **plays** squash on Mondays, **does** judo on Wednesdays, and **goes** swimming on Fridays.*

### 2. الفرق بين `win` / `beat` / `earn` / `gain`
- **win (won — won)**: يفوز بـ **شيء** (مباراة، مسابقة، بطولة، كأس، ميدالية، جائزة).
  - *Egypt **won** the match / the championship / three medals.*
- **beat (beat — beaten)**: يهزم **شخصًا أو فريقًا أو خصمًا**، أو **يحطم رقمًا قياسيًا**.
  - *Al-Ahly **beat** their opponent 2–0.* / *She **beat** the previous record.*
- **earn**: يكسب **مالاً أو رزقًا أو احترامًا** مقابل عمل وجهد.
  - *Professional athletes **earn** a lot of money and **earn** people's respect.*
- **gain**: يكتسب **شيئًا معنويًا أو تدريجيًا** (خبرة `experience`، وزن `weight`، سرعة `speed`، ثقة `confidence`، معرفة `knowledge`).
  - *Young players **gain** valuable experience from international tournaments.*

### 3. الفرق بين `sport` و `sports`
- **sport** (اسم مفرد أو غير معدود): يُشير إلى رياضة واحدة أو مفهوم الرياضة عمومًا.
  - *Rowing is an exciting **sport**.* / ***Sport** keeps both the body and mind healthy.*
- **sports** (اسم جمع أو **صفة مركبة قبل اسم آخر**): نستخدمها دائمًا بحرف **`s`** قبل الكلمات مثل `centre / club / star / day / equipment / clothes`.
  - *We meet at the **sports centre**.* (وليس ~~sport centre~~!)

### 4. الفرق بين `historic` و `historical`
- **historic** (تاريخي مهم لا يُنسى): يُصف به حدث أو لحظة أو نصر أو مبنى له أهمية عظيمة في التاريخ.
  - *Winning the Olympic gold medal was a **historic** victory for Egypt.*
- **historical** (متعلق بالتاريخ ودراسته): يُصف به الكتب والأفلام والأدلة والأحداث المتعلقة بعلم التاريخ والماضي.
  - *We watched a **historical** documentary about the Ancient Olympics.*

---

## خامسًا: ملخص نصوص القراءة (Reading Summary — History of Sports & Egyptian Olympic Heroes)

1. **الرياضة في مصر القديمة (Sports in Ancient Egypt)**:
   - تُثبت النقوش والرسوم المحفورة على جدران مقابر **بني حسن** بالمنيا أن المصريين القدماء مارسوا رياضات منظمة منذ آلاف السنين، مثل **المصارعة (wrestling)** و**الرماية بالقوس (archery)** و**التجديف في النيل (rowing)** و**السباحة (swimming)** و**المبارزة بالعصا (stick fencing / التحطيب)** و**رفع الأثقال**.
2. **الألعاب الأولمبية القديمة والحديثة (Ancient & Modern Olympics)**:
   - انطلقت **الألعاب الأولمبية القديمة** في مدينة **أوليمبيا باليونان عام 776 قبل الميلاد**، وكان الفائزون يحصلون على إكليل من أغصان الزيتون رمزًا للشرف وليس ميداليات معدنية.
   - أُعيد إحياء **الألعاب الأولمبية الحديثة** عام **1896م في أثينا** لتُقام كل أربع سنوات بمشاركة رياضيين من مختلف قارات العالم تحت شعار الصداقة واللعب النظيف (`fair play`).
3. **أبطال مصر الأولمبيون والعالميون (Egyptian Heroes)**:
   - **فريال عبد العزيز**: أول سيدة مصرية تفوز بميدالية ذهبية أولمبية (الكاراتيه — طوكيو 2020).
   - **أحمد الجندي**: بطل الخماسي الحديث؛ حقق الفضية في طوكيو 2020 ثم حطم الرقم القياسي العالمي وتُوج بالذهبية في باريس 2024.
   - **كرم جابر**: أسطورة المصارعة الرومانية (ذهبية أثينا 2004 وفضية لندن 2012)، و**هداية ملاك** (برونزيتان في التايكوندو)، و**سارة سمير** (رفع الأثقال)، إلى جانب **أبطال الإسكواش المصريين** الذين يتصدرون التصنيف العالمي بفضل الانضباط (`discipline`) وقوة التحمل (`stamina`) وعدم الاستسلام (`never giving up`).

---

## سادسًا: مهارات المحادثة والكتابة للامتحان (Dialogue & Paragraph Writing Tips)

### 1. نموذج سريع لمحادثة عن الرياضة المفضلة (Mini Dialogue)
- **Ali**: *What is your favourite sport, Karim?*
- **Karim**: *My favourite sport is squash. I play it at the local sports club.*
- **Ali**: *How often do you work out there?*
- **Karim**: *I practise three times a week with my coach.*
- **Ali**: *Why do you like it so much?*
- **Karim**: *Because it keeps me fit and teaches me discipline and sportsmanship.*

### 2. خطة كتابة الفقرة الإنشائية (110 كلمة — Paragraph Writing)
- **موضوع 1 — `My Favourite Sport`**:
  - **جملة افتتاحية (Topic Sentence)**: *Sport plays a vital role in our daily life, and my favourite sport is ...*
  - **التفاصيل الداعمة**: اذكر هل تستخدم `play / do / go` معها، متى وأين تمارسها، ومن هو بطلك المصري القدوة (`role model`).
  - **الفوائد والخاتمة**: اربط أفكارك بروابط مثل `First of all`, `Moreover`, `In addition`, `Finally` واختم بنصيحة لتشجيع الشباب على ممارسة الرياضة.
- **موضوع 2 — `The Importance of Sports`**:
  - ركّز على أربعة محاور: **اللياقة البدنية (`physical fitness & stamina`)**، **الصحة النفسية وتقليل التوتر (`reducing stress`)**، **القيم الأخلاقية (`teamwork, discipline, sportsmanship`)**، و**تمثيل الوطن في البطولات العالمية (`tournaments & Olympics`)**.
MD;

        $mindmap = C::node(
            'e01-root',
            'Unit 7: مفردات ونصوص الرياضة (Sports)',
            'دليل شامل لمفردات الرياضة والبطولات والاشتقاقات والملاحظات اللغوية وتاريخ الرياضة ومهارات الكتابة.',
            [
                C::node(
                    'e01-b1',
                    'مفردات الرياضة والبطولات (Key Vocabulary)',
                    'الأشخاص والمنشآت والقيم الرياضية والأفعال المركبة الأساسية في الوحدة.',
                    [
                        C::node('e01-b1-1', 'الأشخاص في الرياضة (People)', 'athlete رياضي، coach مدرب، referee حَكَم، opponent خصم، spectator متفرج، competitor متسابق.'),
                        C::node('e01-b1-2', 'البطولات والأرقام (Events & Awards)', 'tournament دورة، championship بطولة، stadium استاد، medal ميدالية، trophy كأس، set/break a record.'),
                        C::node('e01-b1-3', 'اللياقة والأفعال المركبة (Fitness & Verbs)', 'stamina قوة تحمل، discipline انضباط، sportsmanship روح رياضية، warm up، work out، take part in، give up، cheer on، keep fit.'),
                    ]
                ),
                C::node(
                    'e01-b2',
                    'المترادفات والمتضادات والاشتقاق (Word Study)',
                    'العلاقات الدلالية وبناء الكلمات بالبادئات واللاحقات في أسئلة الاختيار من متعدد.',
                    [
                        C::node('e01-b2-1', 'المترادفات والمتضادات (Synonyms & Antonyms)', 'ancient/modern، victory/defeat، active/lazy، individual/team، amateur/professional، brave/cowardly.'),
                        C::node('e01-b2-2', 'البادئات (Prefixes)', 'un- (unfit/unfair)، in- (inactive)، dis- (disqualify/disagree)، re- (replay/restart).'),
                        C::node('e01-b2-3', 'اللاحقات (Suffixes)', '-ist (cyclist)، -er/-or (runner/competitor)، -ship (championship/sportsmanship)، -ion (competition)، -ive (competitive).'),
                    ]
                ),
                C::node(
                    'e01-b3',
                    'ملاحظات لغوية هامة (Language Notes)',
                    'الفروق الدقيقة الأكثر تكرارًا في امتحانات الشهادة الإعدادية.',
                    [
                        C::node('e01-b3-1', 'الأفعال play / do / go مع الرياضات', 'play (football/tennis/squash)، do (judo/karate/gymnastics/athletics)، go (swimming/running/cycling/diving/rowing).'),
                        C::node('e01-b3-2', 'الفرق بين win / beat / earn / gain', 'win (بطولة/ميدالية)، beat (فريق/خصم/رقم قياسي)، earn (مال/احترام)، gain (خبرة/وزن/سرعة/ثقة).'),
                        C::node('e01-b3-3', 'sport vs sports و historic vs historical', 'sports قبل الأسماء (sports centre/club)، وhistoric لحدث عظيم مهم مقابل historical للمتعلق بدراسة التاريخ.'),
                    ]
                ),
                C::node(
                    'e01-b4',
                    'تاريخ الرياضة والأبطال المصريون (Reading)',
                    'رحلة الرياضة من نقوش مصر القديمة والأولمبياد حتى الإنجازات المصرية الحديثة.',
                    [
                        C::node('e01-b4-1', 'الرياضة في مصر القديمة (Ancient Egypt)', 'نقوش مقابر بني حسن توثق المصارعة والرماية والتجديف والسباحة ورفع الأثقال والمبارزة بالعصا.'),
                        C::node('e01-b4-2', 'الألعاب الأولمبية (Olympics)', 'بدأت الألعاب القديمة في أوليمبيا باليونان عام 776 ق.م، وأُعيد إحياؤها حديثًا في أثينا عام 1896م.'),
                        C::node('e01-b4-3', 'الأبطال الأولمبيون المصريون (Heroes)', 'فريال عبد العزيز (كاراتيه)، أحمد الجندي (خماسي حديث)، كرم جابر (مصارعة)، هداية ملاك، ونجوم الإسكواش.'),
                    ]
                ),
                C::node(
                    'e01-b5',
                    'مهارات المحادثة والفقرة (Exam Skills)',
                    'توظيف مفردات الوحدة في سؤال المحادثة وسؤال كتابة الفقرة الإنشائية.',
                    [
                        C::node('e01-b5-1', 'مفاتيح سؤال المحادثة (Dialogue)', 'أسئلة الرياضة المفضلة، ومعدل التدريب (How often)، والمكان (sports club)، والبطل القدوة والسبب.'),
                        C::node('e01-b5-2', 'فقرة My Favourite Sport', 'جملة افتتاحية واضحة، استخدام play/do/go الصحيح، روتين التدريب، والقدوة الرياضية، وخاتمة مشجعة.'),
                        C::node('e01-b5-3', 'فقرة The Importance of Sports', 'اللياقة البدنية وقوة التحمل والصحة النفسية وروح الفريق والانضباط والروح الرياضية باستخدام الروابط.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e01-q01',
                1,
                'My brother likes to ____ judo at the local sports club twice a week.',
                [
                    'play',
                    'do',
                    'go',
                    'make',
                ],
                1,
                'نستخدم الفعل "do" مع فنون القتال (martial arts) مثل judo و karate، وكذلك مع gymnastics و athletics.',
                'easy'
            ),
            C::mcq(
                'p3en-e01-q02',
                2,
                'A ____ is the official person who controls a football match and makes sure players follow the rules.',
                [
                    'referee',
                    'spectator',
                    'coach',
                    'competitor',
                ],
                0,
                'الحَكَم (referee) هو الشخص الرسمي المسؤول عن إدارة المباراة وضمان التزام اللاعبين بالقوانين، أما coach فالمدرب و spectator فالمتفرج.',
                'easy'
            ),
            C::mcq(
                'p3en-e01-q03',
                3,
                'Our school football team played very well and managed to ____ the defending champions 3–1.',
                [
                    'win',
                    'earn',
                    'beat',
                    'gain',
                ],
                2,
                'نستخدم الفعل "beat" بمعنى يهزم عندما يأتي بعده فريق أو شخص أو خصم، بينما نستخدم "win" مع المباراة أو البطولة أو الجائزة.',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q04',
                4,
                'More than 50,000 ____ cheered loudly in the stadium during the final match.',
                [
                    'trophies',
                    'opponents',
                    'referees',
                    'spectators',
                ],
                3,
                'كلمة "spectators" تعني المتفرجين أو الجماهير الحاضرة في الاستاد لمشاهدة المباراة وتشجيع اللاعبين.',
                'easy'
            ),
            C::mcq(
                'p3en-e01-q05',
                5,
                'The Egyptian swimmer trained for years until he managed to ____ the world record.',
                [
                    'break',
                    'earn',
                    'lose',
                    'give',
                ],
                0,
                'التعبير الاصطلاحي الصحيح لتحطيم رقم قياسي قائم هو "break a record" (أو "set a record" لتسجيل رقم جديد).',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q06',
                6,
                'Marathon runners need great ____ to keep running for more than two hours without stopping.',
                [
                    'trophy',
                    'stadium',
                    'stamina',
                    'archery',
                ],
                2,
                'كلمة "stamina" تعني قوة التحمل البدني والقدرة على مواصلة المجهود الرياضي الشاق لفترة طويلة.',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q07',
                7,
                'Every Friday morning, my friends and I ____ cycling along the Nile Corniche.',
                [
                    'do',
                    'go',
                    'play',
                    'have',
                ],
                1,
                'نستخدم الفعل "go" مع الأنشطة والرياضات التي تنتهي بـ "-ing" مثل swimming و running و cycling و diving و rowing.',
                'easy'
            ),
            C::mcq(
                'p3en-e01-q08',
                8,
                'Athletes must always ____ for ten minutes before a race to avoid muscle injuries.',
                [
                    'give up',
                    'cheer on',
                    'take part',
                    'warm up',
                ],
                3,
                'الفعل المركب "warm up" يعني يقوم بالإحماء أو التسخين قبل التمرين أو السباق لحماية العضلات من الإصابات.',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q09',
                9,
                'Shaking hands with your opponent after losing a match is a true sign of ____.',
                [
                    'sportsmanship',
                    'championship',
                    'defeat',
                    'gymnastics',
                ],
                0,
                'الروح الرياضية (sportsmanship) تعني التحلي بالعدل والاحترام وتقبل الفوز والخسارة بأخلاق عالية مثل مصافحة الخصم.',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q10',
                10,
                'Over two hundred countries ____ the Olympic Games every four years.',
                [
                    'give up',
                    'warm up',
                    'take part in',
                    'cheer on',
                ],
                2,
                'التعبير "take part in" يساوي "participate in" ويعني يشارك في حدث أو مسابقة أو بطولة كبرى.',
                'easy'
            ),
            C::mcq(
                'p3en-e01-q11',
                11,
                'The antonym (opposite) of the word "victory" is ____.',
                [
                    'triumph',
                    'defeat',
                    'discipline',
                    'stamina',
                ],
                1,
                'كلمة "victory" تعني انتصار أو فوز، ومضادها الدقيق هو "defeat" (هزيمة)، أما "triumph" فمرادف لها.',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q12',
                12,
                'The ancient Egyptians practised wrestling and archery. The word "ancient" has the same meaning as ____.',
                [
                    'modern',
                    'amateur',
                    'lazy',
                    'very old',
                ],
                3,
                'مرادف (synonym) كلمة "ancient" هو "very old" أو "antique" (قديم جدًا)، بينما مضادها "modern".',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q13',
                13,
                'He started playing squash as an amateur, but now he is a ____ player who competes worldwide.',
                [
                    'professional',
                    'cowardly',
                    'lazy',
                    'individual',
                ],
                0,
                'مضاد كلمة "amateur" (هاوٍ غير محترف) هو "professional" (محترف يتقاضى أجرًا وينافس في البطولات الرسمية).',
                'hard'
            ),
            C::mcq(
                'p3en-e01-q14',
                14,
                'We add the suffix "____" to the word "champion" to form the noun meaning a big sports competition.',
                [
                    '-ist',
                    '-ive',
                    '-ship',
                    '-ion',
                ],
                2,
                'إضافة اللاحقة "-ship" إلى كلمة "champion" (بطل) تُكوّن الاسم "championship" بمعنى بطولة رياضية.',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q15',
                15,
                'Winning Egypt\'s first Olympic gold medal in women\'s karate was a truly ____ moment.',
                [
                    'historical',
                    'historic',
                    'cowardly',
                    'inactive',
                ],
                1,
                'نستخدم "historic" لوصف حدث أو لحظة أو انتصار مهم جدًا وعظيم لا يُنسى في التاريخ، بينما "historical" تصف ما يرتبط بدراسة التاريخ كالكتب والأفلام.',
                'hard'
            ),
            C::mcq(
                'p3en-e01-q16',
                16,
                'Our town has just opened a modern ____ centre with a swimming pool and squash courts.',
                [
                    'sport',
                    'sporting',
                    'sporty',
                    'sports',
                ],
                3,
                'عندما تُستخدم الكلمة كصفة مركبة قبل اسم آخر مثل centre أو club أو star أو equipment فإنها تأتي دائمًا بحرف (s): "sports centre".',
                'hard'
            ),
            C::mcq(
                'p3en-e01-q17',
                17,
                'Young athletes ____ valuable experience when they compete in international tournaments.',
                [
                    'gain',
                    'beat',
                    'win',
                    'score',
                ],
                0,
                'نستخدم الفعل "gain" لاكتساب الأشياء المعنوية أو التدريجية مثل الخبرة (experience) والسرعة (speed) والثقة (confidence) والوزن (weight).',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q18',
                18,
                'The runner was ____ from the race because he broke the competition rules.',
                [
                    'replayed',
                    'disqualified',
                    'unfit',
                    'encouraged',
                ],
                1,
                'البادئة "dis-" تعطي عكس الفعل "qualify" (يتأهل) لتصبح "disqualify" بمعنى يستبعد من المسابقة بسبب مخالفة القوانين.',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q19',
                19,
                'Even when the match was very difficult, the brave players refused to ____.',
                [
                    'keep fit',
                    'warm up',
                    'work out',
                    'give up',
                ],
                3,
                'الفعل المركب "give up" يعني يستسلم أو يتوقف عن المحاولة، والمعنى أن اللاعبين الشجعان رفضوا الاستسلام رغم صعوبة المباراة.',
                'easy'
            ),
            C::mcq(
                'p3en-e01-q20',
                20,
                'Squash is a highly ____ sport that requires speed, focus, and quick decisions.',
                [
                    'compete',
                    'competitor',
                    'competitive',
                    'competition',
                ],
                2,
                'نحتاج هنا إلى صفة (adjective) قبل الاسم "sport"؛ وإضافة اللاحقة "-ive" تُكوّن الصفة "competitive" (تنافسي).',
                'hard'
            ),
            C::mcq(
                'p3en-e01-q21',
                21,
                'Which of the following sports correctly collocates with the verb "do"?',
                [
                    'gymnastics',
                    'squash',
                    'cycling',
                    'volleyball',
                ],
                0,
                'نقول "do gymnastics" (يمارس الجمباز)، بينما نقول "play squash / volleyball" و "go cycling".',
                'hard'
            ),
            C::mcq(
                'p3en-e01-q22',
                22,
                'Before the fencing final, the coach carefully studied the style of our player\'s ____.',
                [
                    'trophy',
                    'stadium',
                    'opponent',
                    'fitness',
                ],
                2,
                'كلمة "opponent" تعني الخصم أو المنافس الذي يواجهه اللاعب في المباراة النهائية.',
                'medium'
            ),
            C::mcq(
                'p3en-e01-q23',
                23,
                'To get the opposite meaning of the adjective "fit", we add the prefix ____.',
                [
                    're-',
                    'un-',
                    'dis-',
                    'in-',
                ],
                1,
                'نضيف البادئة "un-" للصفة "fit" (لائق بدنيًا) لنحصل على عكسها "unfit" (غير لائق بدنيًا).',
                'hard'
            ),
            C::mcq(
                'p3en-e01-q24',
                24,
                'Where were the Ancient Olympic Games first held in 776 BC?',
                [
                    'In Rome, Italy',
                    'In Cairo, Egypt',
                    'In Paris, France',
                    'In Olympia, Greece',
                ],
                3,
                'أُقيمت الألعاب الأولمبية القديمة لأول مرة في مدينة أوليمبيا باليونان عام 776 قبل الميلاد، ثم أُعيد إحياؤها حديثًا في أثينا عام 1896م.',
                'hard'
            ),
            C::tf(
                'p3en-e01-q25',
                25,
                'نستخدم الفعل "play" مع الرياضات التي تعتمد على الكرة أو المضرب مثل football و tennis و squash.',
                true,
                'العبارة صحيحة؛ يُستخدم الفعل "play" مع الرياضات ذات الكرة أو المضرب والألعاب الجماعية التنافسية مثل football و tennis و squash.',
                'easy'
            ),
            C::tf(
                'p3en-e01-q26',
                26,
                'نستخدم الفعل "beat" مع الجوائز والميداليات، فنقول "He beat a gold medal in the Olympics."',
                false,
                'العبارة خاطئة؛ نستخدم الفعل "win" مع الميداليات والجوائز والمباريات (won a gold medal)، أما "beat" فيُستخدم مع الخصم أو الفريق أو تحطيم رقم قياسي.',
                'medium'
            ),
            C::tf(
                'p3en-e01-q27',
                27,
                'تُعد كلمتا "brave" و "cowardly" متضادتين (antonyms)، حيث تعني الأولى شجاعًا والثانية جبانًا.',
                true,
                'العبارة صحيحة؛ "brave" (شجاع / courageous) هي المضاد المباشر لـ "cowardly" (جبان / fearful).',
                'medium'
            ),
            C::tf(
                'p3en-e01-q28',
                28,
                'كلمة "historical" هي الأدق لوصف لحظة رياضية عظيمة لا تُنسى مثل الفوز بأول ذهبية أولمبية، بينما "historic" تعني متعلق بدراسة التاريخ.',
                false,
                'العبارة خاطئة لأن التعريفين معكوسان؛ "historic" تعني حدثًا أو لحظة تاريخية عظيمة لا تُنسى، بينما "historical" تعني متعلقًا بعلم التاريخ والماضي كالكتب والأفلام التاريخية.',
                'hard'
            ),
            C::tf(
                'p3en-e01-q29',
                29,
                'الفعل المركب "work out" يعني يتدرب بدنيًا للحفاظ على اللياقة، بينما "cheer on" يعني يشجع فريقًا أو لاعبًا بالهتاف.',
                true,
                'العبارة صحيحة؛ "work out" معناها يتمرن بدنيًا (في الجيم أو النادي)، و "cheer on" معناها يهتف لتشجيع اللاعبين.',
                'easy'
            ),
            C::tf(
                'p3en-e01-q30',
                30,
                'تُضاف اللاحقة "-ist" لتكوين صفة تعبر عن التنافس، بينما تُضاف اللاحقة "-ive" لتكوين اسم الشخص الذي يمارس الرياضة.',
                false,
                'العبارة خاطئة لأن الوظيفتين معكوستين؛ اللاحقة "-ist" تُكوّن اسم الشخص مثل cyclist و medallist، بينما اللاحقة "-ive" تُكوّن الصفة مثل competitive و active.',
                'hard'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e01',
            'moe-p3-t2-en-e01',
            'Unit 7: مفردات ونصوص الرياضة (Sports Vocabulary & Reading)',
            'المفردات والقراءة',
            self::UNIT_TITLE,
            'uB3aDkVjhbY',
            104,
            'مستر انجليزى',
            $contentAr,
            $mindmap,
            $questions
        );
    }

    /**
     * Lesson E02: Unit 7 — Grammar: Past Habits (Used to, Equivalents, 3-Way Distinction & Would vs Used to).
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson02GrammarUsedTo(): array
    {
        $contentAr = <<<'MD'
## أولاً: الاستخدام والتكوين الكامل لقاعدة `used to` (Past Habits & States)

تُستخدم قاعدة **`used to + inf.`** للتعبير عن **عادة منتظمة في الماضي (past habit)** أو **حالة/حقيقة كانت قائمة في الماضي (past state)**، لكنها **توقفت ولم تعد موجودة في الحاضر**.

### جدول الصيغ الأربع لقاعدة `used to`
| الصيغة (Form) | القاعدة (Structure) | أمثلة تطبيقية (Examples) |
| :--- | :--- | :--- |
| **الإثبات (Affirmative)** | `Subject + used to + inf.` | *He **used to play** squash when he was young.*<br>*There **used to be** a small club in our street.* |
| **النفي الأساسي (Negative 1)** | `Subject + didn't use to + inf.` | *She **didn't use to like** running, but now she loves it.* |
| **النفي بـ never (Negative 2)** | `Subject + never used to + inf.` | *We **never used to train** at night.* |
| **السؤال بـ هل (Yes/No Q)** | `Did + Subject + use to + inf. ?` | ***Did** you **use to go** swimming in summer?*<br>*— Yes, I **did**. / No, I **didn't**.* |
| **السؤال بأداة استفهام (Wh- Q)** | `Wh- + did + Subject + use to + inf. ?` | *Where **did** Ali **use to live** before moving to Cairo?* |

> **أشهر فخ في امتحان الشهادة الإعدادية (CRITICAL TRAP)**:
> - بعد **`didn't`** أو **`Did`** نحذف حرف **`d`** تمامًا فتُكتب **`use to`** (وليس ~~`used to`~~)!
> - أما مع **`never`** فتبقى **`used to`** بحرف **`d`** لأن `never` لا تعيد الفعل للمصدر: *He **never used to** lose.*

---

## ثانيًا: التناقض مع الحاضر باستخدام `but now` (Present Contrast)

عندما نربط بين عادة الماضي والحاضر باستخدام **`but now`**، يجب الانتباه جيدًا لنوع الفعل الأساسي بعد `used to`:

### 1. إذا كان الفعل بعد `used to` فعلاً عاديًا / حركيًا (مثل: `play, live, eat, have, train`)
نستخدم الفعل المساعد للمضارع البسيط (**`don't / doesn't`** أو **`do / does`**):
- *He **used to live** in Aswan, **but now he doesn't**.* (مثبت في الماضي ← منفي في الحاضر)
- *They **used to play** football every day, **but now they don't**.*
- *Salma **used to have** a red bike, **but now she doesn't**.* (الفعل `have` هنا فعل أساسي للملكية!)
- *She **didn't use to like** cycling, **but now she does**.* (منفي في الماضي ← مثبت في الحاضر)

### 2. إذا كان الفعل بعد `used to` هو فعل الكينونة (`be`)
نستخدم في الحاضر **`am / is / are`** (أو النفي **`am not / isn't / aren't`**)، و**يُمنع تمامًا استخدام `don't / doesn't`**!
- *She **used to be** shy, **but now she isn't**.* (وليس ~~`but now she doesn't`~~!)
- *My cousins **used to be** lazy, **but now they aren't**.*
- *I **didn't use to be** fit, **but now I am**.*

---

## ثالثًا: البدائل المتكافئة لقاعدة `used to` (Equivalents)

للتعبير عن نفس المعنى (أن العادة لم تعد موجودة الآن) نستخدم أحد التركيبين التاليين في **زمن المضارع البسيط (Present Simple)**:

| الأداة (Expression) | موضعها في الجملة وشكل الفعل | مثال التحويل من `used to` |
| :--- | :--- | :--- |
| **`no longer`** | تأتي **قبل الفعل الأساسي** (المثبت) و**بعد `am / is / are`**؛ ولا يُنفي الفعل معها لأنها تحمل معنى النفي | *He used to smoke.* = *He **no longer** smokes.*<br>*She used to be late.* = *She is **no longer** late.* |
| **`not ... any longer`**<br>**`not ... any more`** | تأتي في **نهاية الجملة المنفية** فقط (مع `don't / doesn't / am not / isn't / aren't`) | *He used to play tennis.* = *He **doesn't** play tennis **any longer / any more**.*<br>*They used to live here.* = *They **don't** live here **any more**.* |

---

## رابعًا: التمييز الذهبي الثلاثي (The Crucial 3-Way Distinction)

هذا الجدول هو مفتاح الدرجة النهائية في قواعد الوحدة السابعة؛ ركّز دائمًا على **نوع الفاعل** و**هل يوجد `be / get` قبل `used to` أم لا**:

| # | التركيب (Pattern) | المعنى (Meaning) | ما يأتي بعد `to / for` | أمثلة واضحة (Examples) |
| :-: | :--- | :--- | :--- | :--- |
| **1** | **فاعل + `used to`** | عادة في الماضي (انتهت الآن) | **المصدر (`inf.`)** | *Omar **used to run** 5 km every morning.* |
| **2** | **فاعل عاقل + `am / is / are / was / were / get / become` + `used to`** | معتاد على / يعتاد على (`accustomed to`) | **`V-ing`** أو **اسم (`noun`)** أو **ضمير** | *She **is used to waking** up early.*<br>*He **got used to** the hot weather.*<br>*Karim **was used to training** hard.* |
| **3** | **مفعول / أداة غير عاقلة + `is / are / was / were` + `used to`**<br>أو **`used for`** | مبني للمجهول: **يُستخدم لـ / يُستعمل في** | **`used to + inf.`**<br>**`used for + V-ing / noun`** | *A racket **is used to hit** the ball.*<br>*A racket **is used for hitting** the ball.*<br>*A whistle **is used to stop** the match.* |

> **قاعدة ذهبية سريعة**:
> - عاقل + `is/are/was/were/get used to` ← **`V-ing` / noun** (معتاد على، لأن `to` هنا حرف جر).
> - أداة غير عاقلة + `is/are/was/were used to` ← **مصدر `inf.`** (يُستخدم لـ)؛ ومع **`for`** ← **`V-ing`**.

---

## خامسًا: الفرق بين `would + inf.` و `used to + inf.` والماضي البسيط

### 1. متى تتساوى `would` مع `used to`؟
مع **الأفعال الحركية المتكررة (Action Verbs)** في الماضي (مثل `play, go, train, visit, run, wake up`) يمكن استخدام **`would + inf.`** أو **`used to + inf.`** بشرط وجود إطار زمني ماضٍ:
- *When I was a child, I **used to play / would play** football after school.*

### 2. متى يُمنع استخدام `would` تمامًا؟ (أفعال الحالة — Stative Verbs)
مع **أفعال الحالة والثبات (`be, live, have, love, like, hate, know, own, believe`)** نستخدم **`used to`** فقط، و**يُمنع منعًا باتًا استخدام `would`**:
- ✅ *My family **used to live** near the stadium.* | ❌ *My family ~~would live~~ near the stadium.*
- ✅ *There **used to be** a park here.* | ❌ *There ~~would be~~ a park here.*
- ✅ *She **used to have** two bicycles.* | ❌ *She ~~would have~~ two bicycles.*

### 3. الحدث الفردي المحدد في الماضي (`Past Simple` NOT `used to`)
لا نستخدم `used to` للأحداث التي وقعت **مرة واحدة في وقت محدد** مثل (`yesterday, last Friday, in 2022, two days ago`)؛ بل نستخدم **الماضي البسيط (`Past Simple`)**:
- ✅ *Last Friday, our team **won** the cup.* | ❌ *Last Friday, our team ~~used to win~~ the cup.*

---

## سادسًا: أفخاخ الامتحان وتدريبات محلولة (`Correct the Word` & `Rewrite`)

### أ) تدريبات تصحيح الخطأ بين الأقواس (`Complete with the correct form`)
1. *Did your father **(used)** to play handball at university?*
   - **الإجابة**: **`use`** — لأن السؤال يبدأ بـ `Did`، فيعود الفعل للمصدر دون `d`.
2. *Tarek didn't **(used)** to enjoy swimming, but now he loves it.*
   - **الإجابة**: **`use`** — لأن النفي بـ `didn't` يتبعه المصدر `use to`.
3. *Noha used to be nervous before exams, but now she **(doesn't)**.*
   - **الإجابة**: **`isn't`** — لأن الفعل الأساسي بعد `used to` هو `be` وليس فعلاً عاديًا.
4. *Our champion is used to **(train)** for four hours every day.*
   - **الإجابة**: **`training`** — لأن الفاعل عاقل وقبله `is used to` (معتاد على) فيتبعه `V-ing`.
5. *A stopwatch is used to **(measuring)** the exact time of a race.*
   - **الإجابة**: **`measure`** — لأن `stopwatch` أداة غير عاقلة (مبني للمجهول: `is used to + inf.`).
6. *A helmet is used for **(protect)** the cyclist's head.*
   - **الإجابة**: **`protecting`** — لأن حرف الجر `for` بعد `is used` يتبعه دائمًا `V-ing`.

### ب) تدريبات إعادة الصياغة (`Rewrite using the word(s) in brackets`)
1. *Omar used to watch matches at home.* **(any more)**
   - **الحل**: *Omar **doesn't** watch matches at home **any more**.* (ننفي المضارع البسيط بـ `doesn't` ونضع `any more` في النهاية).
2. *Heba used to be afraid of swimming.* **(no longer)**
   - **الحل**: *Heba **is no longer** afraid of swimming.* (نضع `no longer` بعد `is` ونحافظ على الإثبات).
3. *It was my habit to ride a bike to school.* **(used to)**
   - **الحل**: *I **used to ride** a bike to school.* (نحذف `It was my habit to` ونضع `Subject + used to + inf.`).
MD;

        $mindmap = C::node(
            'e02-root',
            'Unit 7: قواعد عادات الماضي (Used to)',
            'القاعدة الكاملة للتعبير عن عادات وحالات الماضي وبدائلها والتمييز الثلاثي والفرق بين used to و would.',
            [
                C::node(
                    'e02-b1',
                    'تكوين قاعدة used to (Forms)',
                    'الصيغ الأربع للتعبير عن عادة أو حالة في الماضي لم تعد موجودة الآن.',
                    [
                        C::node('e02-b1-1', 'الإثبات (Affirmative)', 'Subject + used to + inf. مع جميع الضمائر المفردة والجمع دون تغيير.'),
                        C::node('e02-b1-2', 'النفي (Negative)', 'didn\'t use to + inf. (بدون d) أو never used to + inf. (تبقى d مع never).'),
                        C::node('e02-b1-3', 'الاستفهام (Questions)', 'Did + Subject + use to + inf.? و Wh- + did + Subject + use to + inf.? (دائمًا بدون d).'),
                    ]
                ),
                C::node(
                    'e02-b2',
                    'التناقض والبدائل (Contrast & Equivalents)',
                    'الربط بالحاضر باستخدام but now والتعبير عن نفس المعنى بالمضارع البسيط.',
                    [
                        C::node('e02-b2-1', 'but now مع الأفعال العادية', 'مع الأفعال مثل live/play/have نستخدم doesn\'t/don\'t للنفي و does/do للإثبات.'),
                        C::node('e02-b2-2', 'but now مع فعل to be', 'مع used to be نستخدم isn\'t/aren\'t/am not (أو is/are/am)، ولا نستخدم don\'t/doesn\'t أبدًا.'),
                        C::node('e02-b2-3', 'بدائل no longer و any longer / any more', 'no longer + مضارع بسيط مثبت (وقبل الفعل/بعد be)، و not ... any longer / any more في آخر المنفي.'),
                    ]
                ),
                C::node(
                    'e02-b3',
                    'التمييز الذهبي الثلاثي (3-Way Distinction)',
                    'التفرقة الدقيقة بين المعاني الثلاثة لتركيب used to حسب الفاعل والفعل المساعد.',
                    [
                        C::node('e02-b3-1', 'used to + inf. (عادة ماضية)', 'فاعل + used to + مصدر: كان معتادًا على فعل شيء في الماضي وتوقف الآن.'),
                        C::node('e02-b3-2', 'be / get used to + V-ing / noun', 'فاعل عاقل + am/is/are/was/were/get + used to + V-ing أو اسم: معتاد على.'),
                        C::node('e02-b3-3', 'Passive: be used to + inf. / for + V-ing', 'أداة غير عاقلة + is/are/was/were + used to + مصدر (أو used for + V-ing): يُستخدم لـ.'),
                    ]
                ),
                C::node(
                    'e02-b4',
                    'مقارنة would و Past Simple مع used to',
                    'حدود استخدام would مع الأفعال الحركية ومتى نلتزم بالماضي البسيط فقط.',
                    [
                        C::node('e02-b4-1', 'الأفعال الحركية (Action Verbs)', 'تتساوى would + inf. مع used to + inf. في العادات الحركية المتكررة مثل play و run.'),
                        C::node('e02-b4-2', 'أفعال الحالة (Stative Verbs)', 'أفعال مثل be, live, have, love, know تأخذ used to فقط ويُمنع معها would تمامًا.'),
                        C::node('e02-b4-3', 'حدث فردي محدد (Past Simple)', 'مع وقت محدد مرة واحدة (yesterday / last week / in 2022) نستخدم الماضي البسيط لا used to.'),
                    ]
                ),
                C::node(
                    'e02-b5',
                    'أفخاخ وتطبيقات الامتحان (Exam Traps)',
                    'خطوات التحقق السريع لتجنب الأخطاء المتكررة في التصحيح وإعادة الصياغة.',
                    [
                        C::node('e02-b5-1', 'فخ حرف d مع did و didn\'t', 'احذف d فورًا بعد did/didn\'t (use to) وأبقِها مع never used to والإثبات.'),
                        C::node('e02-b5-2', 'فحص الفاعل العاقل مقابل الأداة', 'اسأل نفسك: هل الفاعل شخص معتاد (V-ing) أم أداة تُستخدم لغرض (to + inf. / for + V-ing)؟'),
                        C::node('e02-b5-3', 'أسئلة Correct & Rewrite', 'راجع الزمن (مضارع مع no longer / any more) ونوع الفعل (be مقابل فعل عادي مع but now).'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e02-q01',
                1,
                'My grandfather ____ play football for the village team when he was young.',
                [
                    'used to',
                    'is used to',
                    'use to',
                    'was used to',
                ],
                0,
                'نستخدم "used to + inf." للتعبير عن عادة منتظمة في الماضي لم تعد موجودة الآن (بعدها المصدر play).',
                'easy'
            ),
            C::mcq(
                'p3en-e02-q02',
                2,
                'Samy ____ like running, but now he trains for marathons every week.',
                [
                    'didn\'t used to',
                    'doesn\'t use to',
                    'didn\'t use to',
                    'wasn\'t used to',
                ],
                2,
                'صيغة النفي الصحيحة لقاعدة عادات الماضي هي "didn\'t use to + inf." مع حذف حرف (d) بعد didn\'t.',
                'easy'
            ),
            C::mcq(
                'p3en-e02-q03',
                3,
                'Did your sister ____ gymnastics when she was at primary school?',
                [
                    'used to do',
                    'use to do',
                    'use to doing',
                    'used to doing',
                ],
                1,
                'في السؤال الذي يبدأ بـ "Did" نحذف حرف (d) فتصبح "use to" ويتبعها الفعل في المصدر (do).',
                'easy'
            ),
            C::mcq(
                'p3en-e02-q04',
                4,
                'Heba ____ go swimming in winter because the water was too cold.',
                [
                    'never use to',
                    'didn\'t used to',
                    'isn\'t used to',
                    'never used to',
                ],
                3,
                'عند النفي باستخدام "never" تبقى كلمة "used" في الماضي بحرف (d): "never used to + inf.".',
                'medium'
            ),
            C::mcq(
                'p3en-e02-q05',
                5,
                'Where ____ you use to live before you moved to Alexandria?',
                [
                    'did',
                    'do',
                    'were',
                    'had',
                ],
                0,
                'تكوين السؤال بأداة استفهام مع عادات الماضي هو: Wh-word + did + Subject + use to + inf.?',
                'medium'
            ),
            C::mcq(
                'p3en-e02-q06',
                6,
                'Nour used to eat a lot of fast food, but now she ____.',
                [
                    'isn\'t',
                    'doesn\'t',
                    'didn\'t',
                    'don\'t',
                ],
                1,
                'الفعل الأساسي بعد used to هو الفعل العادي "eat" والفاعل مفرد (she)، لذا ننفي الحاضر بعد "but now" بـ "doesn\'t".',
                'medium'
            ),
            C::mcq(
                'p3en-e02-q07',
                7,
                'My cousin used to be very shy, but now he ____.',
                [
                    'doesn\'t',
                    'didn\'t',
                    'isn\'t',
                    'aren\'t',
                ],
                2,
                'الفعل الأساسي بعد used to هو فعل الكينونة "be"، لذلك عند التناقض مع الحاضر بـ "but now" نستخدم "isn\'t" وليس "doesn\'t".',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q08',
                8,
                'I didn\'t use to be interested in squash, but now I ____.',
                [
                    'do',
                    'did',
                    'was',
                    'am',
                ],
                3,
                'لأن الفعل بعد didn\'t use to هو "be" والفاعل "I" والجملة الأولى منفية، نثبت الحاضر بعد "but now" باستخدام "am".',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q09',
                9,
                'They didn\'t use to warm up before matches, but now they ____.',
                [
                    'do',
                    'are',
                    'did',
                    'does',
                ],
                0,
                'الفعل الأساسي "warm up" فعل عادي والفاعل جمع (they) والنصف الأول منفي، لذا نثبت الحاضر بعد "but now" باستخدام "do".',
                'medium'
            ),
            C::mcq(
                'p3en-e02-q10',
                10,
                'Tarek used to play video games all day. This means he ____ plays them all day.',
                [
                    'any longer',
                    'any more',
                    'no longer',
                    'never used to',
                ],
                2,
                'تأتي "no longer" قبل الفعل الأساسي المثبت في المضارع البسيط (plays) لتعطي نفس معنى أن العادة لم تعد موجودة.',
                'medium'
            ),
            C::mcq(
                'p3en-e02-q11',
                11,
                'Mona used to train in the evening, so she doesn\'t train in the evening ____.',
                [
                    'no longer',
                    'any longer',
                    'used to',
                    'never',
                ],
                1,
                'نستخدم "any longer" (أو "any more") في نهاية الجملة المنفية في المضارع البسيط لتعبر عن توقف العادة.',
                'medium'
            ),
            C::mcq(
                'p3en-e02-q12',
                12,
                'Choose the grammatically correct sentence that equals "He used to be a careless driver."',
                [
                    'He no longer is a careless driver.',
                    'He isn\'t no longer a careless driver.',
                    'He doesn\'t be a careless driver any more.',
                    'He is no longer a careless driver.',
                ],
                3,
                'مع فعل الكينونة (am/is/are) توضع "no longer" بعده مباشرة وتظل الجملة مثبتة الشكل: "He is no longer a careless driver."',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q13',
                13,
                'Our Olympic swimmer is used to ____ at 5 a.m. every single morning.',
                [
                    'waking up',
                    'wake up',
                    'woke up',
                    'wakes up',
                ],
                0,
                'الفاعل عاقل (Our Olympic swimmer) وقبل used to يوجد "is"، فالمعنى "معتاد على" ويأتي بعدها "V-ing": "is used to waking up".',
                'medium'
            ),
            C::mcq(
                'p3en-e02-q14',
                14,
                'At first, the new player found the training hard, but he soon got used to ____ for three hours a day.',
                [
                    'work out',
                    'working out',
                    'worked out',
                    'works out',
                ],
                1,
                'التركيب "get used to" (يعتاد على) يتبعه دائمًا "V-ing" أو اسم لأن "to" هنا حرف جر، فتصبح الإجابة "working out".',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q15',
                15,
                'A stopwatch is used to ____ the exact time a runner takes to finish a race.',
                [
                    'measuring',
                    'measured',
                    'measure',
                    'measures',
                ],
                2,
                'هنا "A stopwatch" أداة غير عاقلة والجملة مبنية للمجهول بمعنى "تُستخدم لـ"؛ وقاعدة المجهول هي: Object + is/are used to + inf. (measure).',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q16',
                16,
                'A protective helmet is used for ____ a cyclist\'s head during a race.',
                [
                    'protect',
                    'protected',
                    'protects',
                    'protecting',
                ],
                3,
                'في المبني للمجهول مع حرف الجر "for" تكون القاعدة: Object + is/are used for + V-ing، لذا نختار "protecting".',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q17',
                17,
                'Which sentence is grammatically INCORRECT?',
                [
                    'My family would live in Port Said when I was five.',
                    'My family used to live in Port Said when I was five.',
                    'When I was five, we would go swimming every Friday.',
                    'When I was five, we used to go swimming every Friday.',
                ],
                0,
                'الفعل "live" من أفعال الحالة (stative verbs) التي لا يجوز استخدام "would" معها أبدًا؛ نستخدم معها "used to" فقط، بينما يجوز استخدام would مع الفعل الحركي "go".',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q18',
                18,
                'There ____ be an old sports club next to our school ten years ago.',
                [
                    'would',
                    'is used to',
                    'used to',
                    'was used to',
                ],
                2,
                'مع فعل الحالة "be" في عبارة "There ... be" نستخدم "used to" فقط للتعبير عن حالة قائمة في الماضي ولا نستخدم "would" أبدًا.',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q19',
                19,
                'Last Friday, our school team ____ a historic match against the city champions.',
                [
                    'used to win',
                    'won',
                    'is used to winning',
                    'didn\'t use to win',
                ],
                1,
                'لأن الحدث وقع مرة واحدة في وقت ماضٍ محدد ("Last Friday") وليس عادة متكررة، نستخدم زمن الماضي البسيط "won" ولا نستخدم "used to".',
                'medium'
            ),
            C::mcq(
                'p3en-e02-q20',
                20,
                'Because he grew up in Aswan, Karim was used to ____ in very hot weather.',
                [
                    'train',
                    'trained',
                    'trains',
                    'training',
                ],
                3,
                'التركيب "was used to" مع فاعل عاقل (Karim) يعني "كان معتادًا على" ويتبعه "V-ing" أو اسم، فتكون الإجابة "training".',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q21',
                21,
                'Complete with the correct form: "Did they ____ (used) to walk to school when they were younger?"',
                [
                    'use',
                    'using',
                    'uses',
                    'used',
                ],
                0,
                'بعد الفعل المساعد "Did" في السؤال يجب استخدام المصدر "use" بدون حرف (d).',
                'medium'
            ),
            C::mcq(
                'p3en-e02-q22',
                22,
                'Complete with the correct form: "Salma used to have long hair, but now she ____ (isn\'t)."',
                [
                    'don\'t',
                    'doesn\'t',
                    'hasn\'t',
                    'didn\'t',
                ],
                1,
                'الفعل "have" هنا فعل أساسي بمعنى يملك (وليس فعلاً مساعدًا)، لذا نستخدم في الحاضر مع الفاعل المفرد (she) النفي "doesn\'t".',
                'hard'
            ),
            C::mcq(
                'p3en-e02-q23',
                23,
                'A: Did Ali use to play basketball at school?  B: Yes, he ____.',
                [
                    'used',
                    'was',
                    'did',
                    'does',
                ],
                2,
                'السؤال الذي يبدأ بـ "Did ... use to ...?" تكون إجابته المختصرة دائمًا بـ "did" أو "didn\'t": Yes, he did.',
                'easy'
            ),
            C::mcq(
                'p3en-e02-q24',
                24,
                'Which sentence correctly rewrites "Omar used to watch matches at home" using "any more"?',
                [
                    'Omar watches matches at home any more.',
                    'Omar didn\'t watch matches at home any more.',
                    'Omar isn\'t watch matches at home any more.',
                    'Omar doesn\'t watch matches at home any more.',
                ],
                3,
                'لتحويل "used to" باستخدام "any more" نحول الجملة إلى المضارع البسيط المنفي (doesn\'t + inf.) ونضع "any more" في نهاية الجملة.',
                'hard'
            ),
            C::tf(
                'p3en-e02-q25',
                25,
                'في صيغة النفي نكتب "He didn\'t used to play tennis" بإبقاء حرف (d) في كلمة used.',
                false,
                'العبارة خاطئة؛ بعد "didn\'t" نحذف حرف (d) دائمًا لتعود الكلمة إلى المصدر، والصواب: "He didn\'t use to play tennis."',
                'easy'
            ),
            C::tf(
                'p3en-e02-q26',
                26,
                'تظل كلمة "used" بحرف (d) عند النفي باستخدام "never"، فنقول "She never used to arrive late."',
                true,
                'العبارة صحيحة؛ أداة النفي "never" لا تعيد الفعل إلى المصدر، لذا تظل الصيغة "never used to + inf." بحرف (d).',
                'medium'
            ),
            C::tf(
                'p3en-e02-q27',
                27,
                'عند استخدام "but now" بعد الجملة "She used to be lazy"، نكملها بشكل صحيح بـ "but now she doesn\'t".',
                false,
                'العبارة خاطئة؛ لأن الفعل الأساسي بعد used to هو "be"، لذا يجب نفيه في الحاضر بـ "isn\'t" فنقول: "but now she isn\'t".',
                'medium'
            ),
            C::tf(
                'p3en-e02-q28',
                28,
                'إذا سبق التركيب "used to" فاعل عاقل متبوعًا بـ (am / is / are / get)، فإننا نضع بعده (V-ing) أو اسمًا بمعنى "معتاد على".',
                true,
                'العبارة صحيحة؛ التركيب (Subject + be/get used to + V-ing / noun) يعبر عن الاعتياد (accustomed to) ويكون حرف الجر "to" متبوعًا بـ V-ing أو اسم.',
                'hard'
            ),
            C::tf(
                'p3en-e02-q29',
                29,
                'يمكن استخدام "would + inf." بدلاً من "used to" مع جميع أفعال الحالة في الماضي مثل (be, live, have, know).',
                false,
                'العبارة خاطئة؛ يُمنع تمامًا استخدام "would" مع أفعال الحالة (Stative Verbs) مثل be و live و have و love و know، وتُستخدم فقط مع الأفعال الحركية المتكررة.',
                'hard'
            ),
            C::tf(
                'p3en-e02-q30',
                30,
                'مع الأدوات والأشياء غير العاقلة نستخدم (is/are used to + inf.) أو (is/are used for + V-ing) للتعبير عن الغرض بمعنى "يُستخدم لـ".',
                true,
                'العبارة صحيحة؛ في صيغة المبني للمجهول مع الأداة غير العاقلة نستخدم "is/are used to + المصدر" أو "is/are used for + V-ing".',
                'medium'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e02',
            'moe-p3-t2-en-e02',
            'Unit 7: قواعد عادات الماضي (Used to / Past Habits)',
            'القواعد اللغوية',
            self::UNIT_TITLE,
            'yCY0Q2cIjXs',
            44,
            'مستر عمرو رجب',
            $contentAr,
            $mindmap,
            $questions
        );
    }
}
