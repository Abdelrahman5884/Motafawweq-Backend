<?php

namespace App\Support\Ministry\Prep3Term2English;

use App\Support\Ministry\Prep3Term2EnglishCatalog as C;

/**
 * Unit 11 of Egyptian MOE 3rd Preparatory Term 2 English (2026 New Curriculum):
 * Unit 11: Stories on the Move — قصص متحركة وأدب الرحلات
 *  - E09: مفردات ونصوص أدب الرحلات والقصص (Stories on the Move)
 *  - E10: قواعد الماضي التام والروابط الزمنية (Past Perfect & Linkers)
 */
final class Unit11StoriesData
{
    private const UNIT_TITLE = 'Unit 11: Stories on the Move — قصص متحركة وأدب الرحلات';

    /**
     * @return list<array{lesson: array<string, mixed>, exam: array<string, mixed>}>
     */
    public static function bundles(): array
    {
        return [
            self::lesson09TravelStoriesVocabularyAndReading(),
            self::lesson10PastPerfectAndTimeLinkers(),
        ];
    }

    /**
     * Lesson E09: Unit 11 — مفردات ونصوص أدب الرحلات والقصص (Stories on the Move)
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson09TravelStoriesVocabularyAndReading(): array
    {
        $contentAr = <<<'MD'
## أولاً: المفردات الأساسية للوحدة (Key Vocabulary — Stories on the Move & Travel Tales)

### 1) مفردات الرحلات والمواصلات ووثائق السفر (Travel, Transport & Documents)
| الكلمة الإنجليزية | النطق / النوع | المعنى بالعربية | مثال تطبيقي |
| --- | --- | --- | --- |
| **journey** | (n.) | رحلة طويلة (غالبًا برية أو بين مدينتين/بلدين) | It was a six-hour **journey** from Cairo to Aswan by train. |
| **voyage** | (n.) | رحلة طويلة بالبحر (أو الفضاء) | The sailor wrote a book about his **voyage** across the Pacific. |
| **trip** | (n.) | رحلة قصيرة (للعمل أو النزهة أو المدرسة) ذهابًا وعودة | We went on a school **trip** to the Grand Egyptian Museum. |
| **flight** | (n.) | رحلة جوية بالطائرة | Our **flight** to Rome takes off at 8:30 a.m. |
| **tour** | (n.) | جولة سياحية منظمة لزيارة عدة معالم | The guide led us on a walking **tour** of Old Cairo. |
| **excursion** | (n.) | نزهة أو رحلة قصيرة ممتعة ضمن مجموعة | The hotel organised an **excursion** to the nearby oasis. |
| **destination** | (n.) | وجهة السفر (المكان المقصود الوصول إليه) | Luxor is a favourite winter **destination** for tourists. |
| **route** | (n.) | مسار / خط سير الرحلة | The caravan followed an ancient desert **route**. |
| **itinerary** | (n.) | جدول / برنامج تفصيلي للرحلة | Check the **itinerary** to see which museum we visit tomorrow. |
| **luggage / baggage** | (n. — uncountable) | أمتعة السفر / الحقائب (اسم غير معدود!) | Keep your **luggage** close to you at the station. |
| **passport** | (n.) | جواز سفر | Don't forget to renew your **passport** before travelling abroad. |
| **boarding pass** | (n.) | بطاقة صعود الطائرة (أو السفينة) | Show your **boarding pass** at Gate 12 before boarding. |
| **departure** | (n.) | المغادرة / الإقلاع | The **departure** board shows our train leaves from Platform 3. |
| **arrival** | (n.) | الوصول | We waited in the **arrival** hall to welcome our uncle. |
| **railway** | (n.) | خط السكة الحديد | The **railway** connects Cairo with Upper Egypt. |
| **harbour / harbor** | (n.) | ميناء بحري (مرفأ للسفن) | Hundreds of fishing boats rested safely in Alexandria **harbour**. |
| **caravan** | (n.) | قافلة (مسافرين أو تجار عبر الصحراء) | A **caravan** of traders crossed the Sahara carrying spices. |
| **explorer** | (n.) | مُستكشِف | Ibn Battuta was one of the greatest **explorers** in history. |
| **navigator** | (n.) | ملاح / قبطان يحدد الاتجاهات في البحر أو الجو | Skilled **navigators** used the stars to find their way at sea. |

### 2) مفردات القصة وأدب الرحلات والصفات الوصفية (Storytelling & Descriptive Words)
| الكلمة الإنجليزية | النوع | المعنى بالعربية | الاستخدام الدقيق |
| --- | --- | --- | --- |
| **tale** | (n.) | حكاية / قصة مشوقة | Grandfather told us an exciting **tale** about his youth at sea. |
| **narrator** | (n.) | الراوي (الشخص الذي يسرد أحداث القصة) | The **narrator** describes the desert storm in vivid detail. |
| **plot** | (n.) | الحبكة (تسلسل أحداث القصة) | The novel has a clever **plot** full of unexpected twists. |
| **setting** | (n.) | الإطار الزمني والمكاني للقصة (الزمان والمكان) | The **setting** of the story is 19th-century London and India. |
| **character** | (n.) | شخصية في قصة أو رواية | Phileas Fogg is the main **character** of the novel. |
| **conflict** | (n.) | الصراع / العقبة الرئيسية في القصة | A sudden storm creates the central **conflict** in the tale. |
| **climax** | (n.) | ذروة الأحداث (أكثر لحظة تشويقًا وحسمًا) | The rescue at sea is the dramatic **climax** of the story. |
| **moral** | (n.) | المغزى الأخلاقي / العبرة من القصة | The **moral** of the tale is that patience leads to success. |
| **diary / journal** | (n.) | مفكرة يومية / يوميات رحلة | She kept a travel **journal** (or **diary**) during her trip. |
| **souvenir** | (n.) | هدية تذكارية من مكان السفر | I bought a silver keychain as a **souvenir** from Siwa. |
| **landmark** | (n.) | معلم سياحي أو تاريخي بارز | The Citadel of Qaitbay is a famous **landmark** in Alexandria. |
| **breathtaking** | (adj.) | خلاب / يخطف الأنفاس من شدة جماله | The sunset over the Nile was absolutely **breathtaking**. |
| **unforgettable** | (adj.) | لا يُنسى | Visiting Abu Simbel was an **unforgettable** adventure. |
| **thrilling** | (adj.) | مثير / مشوق جدًا | Riding a hot-air balloon over Luxor was a **thrilling** experience. |
| **remote** | (adj.) | ناءٍ / بعيد جدًا ومعزول | They discovered a **remote** village high in the mountains. |

### 3) أهم الأفعال المركبة للسفر (Essential Travel Phrasal Verbs)
- **set off / set out**: ينطلق في رحلة — *We **set off** at dawn to catch the first ferry.*
- **check in**: يسجل الوصول (في الفندق أو المطار) — *Passengers must **check in** two hours before the flight.*
- **check out**: يسجل المغادرة ويدفع الحساب (من الفندق) — *We **checked out** of the hotel at 11 a.m.*
- **take off**: تقلع الطائرة (عكسها **land** تهبط) — *The plane **took off** smoothly despite the wind.*
- **get on / get off**: يركب / ينزل من (القطار، الأتوبيس، الطائرة، السفينة) — *He **got on** the train in Tanta and **got off** in Alexandria.*
- **look around**: يتجول ليتفقد المكان — *After resting, we went out to **look around** the old market.*

---

## ثانيًا: المترادفات والمتضادات (Synonyms & Antonyms)
| الكلمة (Word) | المرادف (Synonym) | المضاد (Antonym) | المعنى بالعربية |
| --- | --- | --- | --- |
| **depart** | leave / set off | **arrive** | يغادر × يصل |
| **ancient** | very old / historic | **modern** | قديم جدًا / أثري × حديث |
| **exciting** | thrilling / fascinating | **boring** | مثير / مشوق × ممل |
| **remote** | distant / faraway | **nearby / close** | ناءٍ / بعيد × قريب |
| **unforgettable** | memorable | **forgettable** | لا يُنسى × قابل للنسيان |
| **crowded** | packed / busy | **empty / quiet** | مزدحم × فارغ / هادئ |
| **safe** | secure / protected | **risky / dangerous** | آمن × محفوف بالمخاطر |
| **breathtaking** | stunning / amazing | **ordinary / ugly** | خلاب / مذهل × عادي / قبيح |
| **luggage** | baggage / suitcases | — | أمتعة السفر |
| **tale** | story / narrative | — | حكاية / قصة |

---

## ثالثًا: البادئات واللاحقات (Prefixes & Suffixes — Word Building)
سؤال اشتقاق الكلمات بالبادئات واللاحقات ثابت في امتحان الشهادة الإعدادية 2026:

| البادئة / اللاحقة | الوظيفة | أمثلة الوحدة 11 |
| --- | --- | --- |
| **-er / -or** (Suffix) | تحول الفعل إلى اسم الفاعل (الشخص القائم بالفعل) | explore → **explorer** / navigate → **navigator** / narrate → **narrator** / travel → **traveller** |
| **-al** (Suffix) | تحول بعض الأفعال إلى اسم أو الاسم إلى صفة | arrive → **arrival** / tradition → **traditional** / coast → **coastal** / culture → **cultural** |
| **-able** (Suffix) | تكوّن صفة بمعنى «قابل لـ / يمكن أن...» | forget → **forgettable** / enjoy → **enjoyable** / comfort → **comfortable** / memory → **memorable** |
| **-ing / -ed** (Suffixes) | صفات `-ing` تصف **المُسبِّب** للشعور، وصفات `-ed` تصف **الشخص الشاعر** به | **thrilling** (مثير) vs **thrilled** (مبتهج/متحمس) — **exciting** vs **excited** — **tiring** vs **tired** |
| **un-** (Prefix) | تعطي عكس الصفة (النفي) | forgettable → **unforgettable** / safe → **unsafe** / usual → **unusual** / comfortable → **uncomfortable** |
| **in-** (Prefix) | تعطي عكس الصفة | credible → **incredible** / expensive → **inexpensive** / formal → **informal** |
| **re-** (Prefix) | تعني «مرة أخرى / إعادة» (again) | turn → **return** / visit → **revisit** / tell → **retell** / pack → **repack** |
| **dis-** (Prefix) | تعطي عكس الفعل أو الاسم | appear → **disappear** / agree → **disagree** / advantage → **disadvantage** / cover → **discover** |

---

## رابعًا: الملاحظات والفروق اللغوية الهامة (Important Language Notes)

### 1) الفرق بين كلمات «الرحلة»: `journey` / `trip` / `voyage` / `flight` / `tour`
- **journey**: رحلة طويلة عادةً من مكان إلى آخر (برًا أو بالقطار أو السيارة) وتُركز على المسافة والوقت المستغرق.
- **trip**: رحلة قصيرة ذهابًا وإيابًا لغرض محدد (عمل: *business trip* / مدرسة: *school trip* / عطلة قصيرة: *day trip*).
- **voyage**: رحلة طويلة جدًا **بالسفينة في البحر** أو **بمركبة في الفضاء** (*a sea voyage / a space voyage*).
- **flight**: رحلة **جوية بالطائرة** فقط (*a direct flight to Paris*).
- **tour**: جولة منظمة لزيارة عدة معالم أو مدن ومعرفة معلومات عنها (*a guided tour*).

### 2) أفعال الوصول: `arrive in` / `arrive at` / `reach` / `get to`
- **arrive in + مكان كبير** (دولة / مدينة / عاصمة): *The caravan **arrived in** Cairo / Egypt.*
- **arrive at + مكان صغير محدد** (محطة / مطار / ميناء / فندق / مدرسة): *We **arrived at** the airport / the harbour / the station.*
- **reach + المكان مباشرةً (بدون أي حرف جر!)**: *The explorers **reached** the remote village at dusk.* (خطأ فادح: ~~reached to~~ أو ~~reached at~~).
- **get to + أي مكان** (صغير أو كبير): *How did you **get to** the railway station?*
- **ملاحظة**: مع الكلمات `home / here / there` لا نستخدم حرف جر مع `arrive` أو `get` (*arrive home / get there*).

### 3) `luggage / baggage` (اسم غير معدود — Uncountable Noun)
- لا تُجمع أبدًا بـ `s` (خطأ قاتل في الامتحان: ~~luggages~~ أو ~~baggages~~).
- تُعامل دائمًا معاملة **المفرد** (`is / was / has`): *My **luggage is** too heavy to carry.*
- لتحديد العدد نستخدم: **a piece of luggage** / **two pieces of luggage** / **three bags / suitcases**.

### 4) `experience` (معدود أم غير معدود؟)
- **غير معدود (`experience` بدون `a/an` وبدون `s`)** = **الخبرة العملية أو المعرفة المكتسبة عبر الزمن**:
  - *She has ten years of **experience** as a tour guide.*
- **معدود (`an experience` / `experiences`)** = **تجربة حياتية أو موقف محدد مررت به**:
  - *Sailing down the Nile was **an unforgettable experience**.*

### 5) التعبير الاصطلاحي `on the move` ومتلازمات الوحدة (Collocations)
- **on the move**: في حركة مستمرة / في سفر وترحال دائم — *Nomads and travel writers are always **on the move**.*
- **make a journey** / **go on a trip (tour / voyage / excursion)** / **take a flight** / **catch (or miss) a train** / **keep a diary (or journal)** / **buy a souvenir**.

---

## خامسًا: ملخص نصوص القراءة وأدب الرحلات الكلاسيكي (Reading Overview)
تتناول الوحدة **قصص أدب الرحلات (Travel Tales)** التي تنقل القارئ عبر القارات والثقافات:
1. **ابن بطوطة (Ibn Battuta — 1304–1369)**:
   - رحالة وعالم مغربي انطلق من طنجة وعمره 21 عامًا، وجاب أكثر من **117,000 كيلومتر** عبر إفريقيا والشرق الأوسط والهند والصين على مدار نحو 30 عامًا.
   - أملى ذكرياته في كتابه الشهير **«الرحلة» (*Al-Rihla*)**، الذي يُعد مرجعًا تاريخيًا وجغرافيًا فريدًا لوصف العادات والمدن والموانئ.
2. **ماركو بولو (Marco Polo — 1254–1324)**:
   - تاجر ورحالة من مدينة البندقية (Venice) سافر برفقة عائلته عبر **طريق الحرير (the Silk Road)** إلى الصين، وألهمت كتاباته (*The Travels of Marco Polo*) الأوروبيين للاستكشاف والتجارة.
3. **رواية «حول العالم في 80 يومًا» (*Around the World in 80 Days*) — جول فيرن (Jules Verne)**:
   - تحكي عن الرجل الإنجليزي المنظم **فيلياس فوج (Phileas Fogg)** ومساعده المخلص **باسبارتو (Passepartout)** اللذين خاضا رهانًا جريئًا للدوران حول العالم في 80 يومًا باستخدام القطارات والسفن البخارية وحتى الفيلة في الهند.
   - تجسد الرواية عناصر القصة المتكاملة: **الإطار (`setting`)** لندن والقرن التاسع عشر، **الشخصيات (`characters`)** فوج وباسبارتو والمحقق فيكس، **الصراع (`conflict`)** العواصف وتأخر القطارات والمطاردة، **الذروة (`climax`)** اعتقاد فوج أنه تأخر يومًا واحدًا، ثم **الحل والمغزى (`moral`)** أن الإرادة وتنظيم الوقت وروح الصداقة تصنع المعجزات.

---

## سادسًا: مهارات المحادثة والفقرة الإنشائية (Dialogue & Paragraph Writing Tips)

### 1) مفاتيح حل سؤال المحادثة (Travel Dialogue)
عند إكمال حوار عن رحلة أو حجز تذكرة أو مطار، ركز على الأسئلة الأساسية:
- *Where did you go on your last trip?* → *I went to Luxor / Alexandria.*
- *How did you travel there?* → *We travelled by train / plane.*
- *How long did the journey take?* → *It took about five hours.*
- *What landmarks did you see?* → *We visited Karnak Temple and the Valley of the Kings.*
- *Did you buy any souvenirs?* → *Yes, I bought some handmade souvenirs for my family.*

### 2) خطة ونموذج فقرة إنشائية (110 كلمات — `An Unforgettable Journey`)
- **الجملة الافتتاحية (Topic Sentence)**: اذكر اسم الرحلة ومتى ومع من ذهبت.
- **العرض (Body)**: استخدم مفردات الوحدة (`set off`, `route`, `landmark`, `breathtaking`, `souvenir`, `thrilling`) مع روابط التسلسل (`First`, `After that`, `Finally`).
- **الخاتمة (Conclusion)**: اذكر شعورك والمغزى (`unforgettable experience`).

> **Model Paragraph — An Unforgettable Journey:**
> Last winter, I went on an unforgettable journey to Luxor with my family. We set off early in the morning and took a comfortable train from Cairo. Although the journey was long, the views of the green fields and the Nile along the route were breathtaking. When we arrived in Luxor, we checked in at a nice hotel near the river. According to our itinerary, we went on a guided tour of Karnak Temple and the Valley of the Kings. Our guide shared thrilling tales about ancient Egyptian landmarks. Before checking out, I bought a small papyrus painting as a souvenir and wrote everything in my travel journal. It was truly an unforgettable experience that taught me to appreciate our rich heritage.
MD;

        $mindmap = C::node(
            'e09-root',
            'Unit 11: Stories on the Move — أدب الرحلات والقصص',
            'مفردات السفر وأدب الرحلات وعناصر القصة، المترادفات والمتضادات والاشتقاق، والفروق اللغوية ومهارات الكتابة.',
            [
                C::node(
                    'e09-b1',
                    'مفردات الرحلات والسفر (Travel Vocabulary)',
                    'أنواع الرحلات، وثائق المطار والموانئ، وأهم الأفعال المركبة المرتبطة بالسفر.',
                    [
                        C::node('e09-b1-1', 'أنواع الرحلات (journey / voyage / trip)', 'journey طويلة برية، voyage بحرية أو فضائية، trip قصيرة، flight جوية، tour جولة سياحية، excursion نزهة جماعية.'),
                        C::node('e09-b1-2', 'المطار والموانئ (passport / harbour)', 'passport جواز سفر، boarding pass بطاقة صعود، luggage أمتعة، itinerary برنامج رحلة، departure مغادرة، arrival وصول، harbour ميناء.'),
                        C::node('e09-b1-3', 'الأفعال المركبة (set off / check in)', 'set off/out ينطلق، check in يسجل وصول، check out يسجل مغادرة، take off تقلع الطائرة، get on/off يركب/ينزل، look around يتجول.'),
                    ]
                ),
                C::node(
                    'e09-b2',
                    'عناصر القصة وأدب الرحلات (Storytelling)',
                    'المصطلحات الأدبية الأساسية لبناء القصة القصيرة وتدوين يوميات الرحلات.',
                    [
                        C::node('e09-b2-1', 'الإطار والشخصيات (setting / narrator)', 'setting الزمان والمكان، character الشخصية، narrator الراوي، tale الحكاية أو القصة المشوقة.'),
                        C::node('e09-b2-2', 'الحبكة والصراع (plot / conflict / climax)', 'plot تسلسل الأحداث، conflict الصراع أو العقبة، climax ذروة الأحداث ونقطة التحول الحاسمة.'),
                        C::node('e09-b2-3', 'المغزى واليوميات (moral / journal)', 'moral العبرة الأخلاقية، diary/journal يوميات الرحلة، souvenir تذكار، landmark معلم بارز.'),
                    ]
                ),
                C::node(
                    'e09-b3',
                    'المترادفات والمتضادات والاشتقاق (Word Building)',
                    'العلاقات الدلالية بين الكلمات وكيفية تكوين الأسماء والصفات والأضداد بالبادئات واللاحقات.',
                    [
                        C::node('e09-b3-1', 'أهم المتضادات (Antonyms)', 'depart × arrive — ancient × modern — exciting × boring — remote × nearby — crowded × empty — safe × risky.'),
                        C::node('e09-b3-2', 'اللاحقات (-er/-or, -al, -able, -ing/-ed)', 'explorer/navigator/narrator للفاعل، arrival للاسم، unforgettable للصفة، thrilling (مُسبِّب) مقابل thrilled (شاعر).'),
                        C::node('e09-b3-3', 'البادئات (un-, in-, re-, dis-)', 'un- و in- و dis- لتكوين العكس (unforgettable / incredible / disappear)، و re- للتكرار (return / revisit / retell).'),
                    ]
                ),
                C::node(
                    'e09-b4',
                    'الفروق والملاحظات اللغوية (Language Notes)',
                    'أكثر نقاط الفروق الدقيقة ورودًا في أسئلة الاختيار والتصحيح بالامتحان.',
                    [
                        C::node('e09-b4-1', 'أفعال الوصول (arrive / reach / get to)', 'arrive in لمكان كبير، arrive at لمكان صغير، reach بدون حرف جر مطلقًا، get to لأي مكان.'),
                        C::node('e09-b4-2', 'luggage & experience', 'luggage غير معدود دائمًا (تأخذ is/was ولا تُجمع)، بينما experience غير معدود للخبرة ومعدود (an experience) للتجربة المحددة.'),
                        C::node('e09-b4-3', 'تعبيرات ومتلازمات (on the move)', 'on the move في ترحال وحركة دائمة، keep a diary، go on a trip، make a journey، take a flight.'),
                    ]
                ),
                C::node(
                    'e09-b5',
                    'القراءة ومهارات الامتحان (Reading & Writing)',
                    'أشهر نماذج أدب الرحلات الكلاسيكية مع استراتيجية حل المحادثة وكتابة الفقرة.',
                    [
                        C::node('e09-b5-1', 'ابن بطوطة وماركو بولو', 'ابن بطوطة صاحب «الرحلة» (117 ألف كم عبر 3 قارات)، وماركو بولو رحالة طريق الحرير إلى الصين.'),
                        C::node('e09-b5-2', 'حول العالم في 80 يومًا (Jules Verne)', 'مغامرة فيلياس فوج وباسبارتو عبر القارات بالقطار والسفينة؛ نموذج عملي للصراع والذروة والإصرار.'),
                        C::node('e09-b5-3', 'المحادثة والفقرة (Dialogue & Paragraph)', 'أسئلة حجز الرحلات والمطارات، وخطة كتابة 110 كلمات عن An Unforgettable Journey باستخدام مفردات الوحدة.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e09-q01',
                1,
                'Choose the correct answer: A long journey by sea or in space is called a ...... .',
                [
                    'flight',
                    'voyage',
                    'excursion',
                    'railway',
                ],
                1,
                'كلمة voyage تُستخدم تحديدًا للرحلة الطويلة بالبحر أو في الفضاء، بينما flight للرحلة الجوية بالطائرة وexcursion للنزهة القصيرة.',
                'easy'
            ),
            C::mcq(
                'p3en-e09-q02',
                2,
                'Choose the correct answer: The place to which a traveller is going is called their ...... .',
                [
                    'departure',
                    'itinerary',
                    'destination',
                    'souvenir',
                ],
                2,
                'كلمة destination تعني «وجهة السفر» أي المكان المقصود الوصول إليه، بينما departure تعني المغادرة وitinerary برنامج الرحلة.',
                'easy'
            ),
            C::mcq(
                'p3en-e09-q03',
                3,
                'Choose the correct answer: Our express train finally ...... Alexandria at 7 p.m. yesterday.',
                [
                    'arrived in',
                    'arrived at',
                    'reached to',
                    'got in',
                ],
                0,
                'نستخدم arrive in قبل المدن والدول والأماكن الكبيرة (مثل Alexandria)، بينما arrive at للأماكن الصغيرة وreach لا يأخذ حرف جر.',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q04',
                4,
                'Choose the correct answer: After a long drive across the desert, the explorers ...... the remote oasis before sunset.',
                [
                    'reached to',
                    'arrived',
                    'got',
                    'reached',
                ],
                3,
                'الفعل reach (يصل إلى) فعل متعدٍّ يليه المكان مباشرةً دون أي حرف جر، لذا الإجابة الصحيحة reached فقط.',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q05',
                5,
                'Choose the correct answer: All of the passenger\'s ...... checked carefully at the airport security desk.',
                [
                    'luggages were',
                    'luggage were',
                    'luggage was',
                    'baggages are',
                ],
                2,
                'كلمتا luggage وbaggage أسماء غير معدودة لا تُجمع بإضافة s وتأخذ دائمًا فعلًا مفردًا (was / is).',
                'easy'
            ),
            C::mcq(
                'p3en-e09-q06',
                6,
                'Choose the correct answer: You must show your passport and ...... at the gate before getting on the plane.',
                [
                    'boarding pass',
                    'caravan',
                    'landmark',
                    'climax',
                ],
                0,
                'boarding pass هي بطاقة صعود الطائرة التي تُعرض مع جواز السفر عند بوابة الإقلاع.',
                'easy'
            ),
            C::mcq(
                'p3en-e09-q07',
                7,
                'Choose the correct answer: We decided to ...... early in the morning to avoid the heavy traffic on the highway.',
                [
                    'check out',
                    'get off',
                    'look up',
                    'set off',
                ],
                3,
                'الفعل المركب set off (ومثله set out) يعني «ينطلق في رحلة»، وهو المناسب للمعنى.',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q08',
                8,
                'Choose the correct answer: The antonym of the adjective "remote" is ...... .',
                [
                    'distant',
                    'nearby',
                    'faraway',
                    'isolated',
                ],
                1,
                'remote تعني «ناءٍ / بعيد جدًا»، ومضادها nearby (قريب)، بينما distant وfaraway مرادفات لها.',
                'easy'
            ),
            C::mcq(
                'p3en-e09-q09',
                9,
                'Choose the correct answer: The flight will depart at 9:00 a.m. The opposite of "depart" is ...... .',
                [
                    'arrive',
                    'leave',
                    'sail',
                    'start',
                ],
                0,
                'depart معناها «يغادر»، وعكسها المباشر arrive (يصل)، أما leave فمرادف لها.',
                'easy'
            ),
            C::mcq(
                'p3en-e09-q10',
                10,
                'Choose the correct answer: We add the suffix "......" to the verb "arrive" to form the noun meaning the act of reaching a place.',
                [
                    '-er',
                    '-able',
                    '-al',
                    '-ing',
                ],
                2,
                'بإضافة اللاحقة -al إلى الفعل arrive نحصل على الاسم arrival (الوصول).',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q11',
                11,
                'Choose the correct answer: To give the opposite of "forgettable", we add the prefix "......".',
                [
                    'dis-',
                    'un-',
                    're-',
                    'in-',
                ],
                1,
                'البادئة un- تعطي عكس forgettable لتصبح unforgettable بمعنى «لا يُنسى».',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q12',
                12,
                'Choose the correct answer: Watching the sunrise from the top of Mount Sinai was a truly ...... experience.',
                [
                    'thrilled',
                    'bored',
                    'excited',
                    'thrilling',
                ],
                3,
                'نصف التجربة نفسها (المُسبِّبة للشعور)، لذلك نستخدم الصفة المنتهية بـ -ing وهي thrilling (مثيرة ومشوقة).',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q13',
                13,
                'Choose the correct answer: In storytelling, the most exciting and decisive turning point of the plot is called the ...... .',
                [
                    'setting',
                    'moral',
                    'climax',
                    'narrator',
                ],
                2,
                'climax هي «ذروة الأحداث» ونقطة التحول الأكثر تشويقًا في القصة، أما setting فالزمان والمكان وmoral المغزى.',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q14',
                14,
                'Choose the correct answer: The lesson about right and wrong that readers learn from a tale is its ...... .',
                [
                    'moral',
                    'conflict',
                    'route',
                    'harbour',
                ],
                0,
                'moral تعني «المغزى الأخلاقي أو العبرة» المستفادة من الحكاية.',
                'easy'
            ),
            C::mcq(
                'p3en-e09-q15',
                15,
                'Choose the correct answer: The tourists ...... the harbour just in time to catch the ferry to the island.',
                [
                    'arrived in',
                    'arrived at',
                    'reached at',
                    'got into',
                ],
                1,
                'الميناء (the harbour) مكان صغير ومحدد، ولذلك نستخدم معه arrive at (وليس arrive in ولا reached at).',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q16',
                16,
                'Choose the correct answer: Nadia bought a handmade papyrus painting as a ...... of her trip to Luxor.',
                [
                    'passport',
                    'plot',
                    'itinerary',
                    'souvenir',
                ],
                3,
                'souvenir تعني «هدية تذكارية» يشتريها المسافر ليتذكر بها المكان الذي زاره.',
                'easy'
            ),
            C::mcq(
                'p3en-e09-q17',
                17,
                'Choose the correct answer: The view of the Nile from the felucca was breathtaking. "Breathtaking" is closest in meaning to ...... .',
                [
                    'stunning',
                    'ordinary',
                    'crowded',
                    'risky',
                ],
                0,
                'breathtaking تعني «خلاب / يخطف الأنفاس»، وأقرب مرادف لها هو stunning (مذهل ورائع الجمال).',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q18',
                18,
                'Choose the correct answer: Travelling across Morocco alone was ...... that taught him patience and courage.',
                [
                    'an unforgettable experiences',
                    'unforgettable experience',
                    'an unforgettable experience',
                    'many unforgettable experience',
                ],
                2,
                'عندما تعني experience «تجربة أو موقفًا محددًا في الحياة» فإنها تكون اسمًا معدودًا مفردًا يسبقه a/an: an unforgettable experience.',
                'hard'
            ),
            C::mcq(
                'p3en-e09-q19',
                19,
                'Choose the correct answer: Before the tour began, the guide gave every student a detailed ...... showing all places and times.',
                [
                    'diary',
                    'conflict',
                    'harbour',
                    'itinerary',
                ],
                3,
                'itinerary هو «البرنامج أو الجدول التفصيلي للرحلة» الذي يوضح أماكن الزيارة ومواعيدها.',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q20',
                20,
                'Choose the correct answer: The person who tells the events of a story to the reader is the ...... .',
                [
                    'navigator',
                    'narrator',
                    'explorer',
                    'character',
                ],
                1,
                'narrator (الراوي) مشتقة من الفعل narrate + اللاحقة -or، أما navigator فتعني الملاح وexplorer المستكشف.',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q21',
                21,
                'Choose the correct answer: Like Ibn Battuta, modern travel writers are always ......, discovering new cities and cultures.',
                [
                    'on the move',
                    'in the move',
                    'at the move',
                    'by the move',
                ],
                0,
                'التعبير الاصطلاحي الصحيح هو on the move ويعني «في حركة مستمرة / في سفر وترحال دائم».',
                'hard'
            ),
            C::mcq(
                'p3en-e09-q22',
                22,
                'Choose the correct answer: When you arrive at a hotel and register at the reception desk to receive your room key, you ...... .',
                [
                    'take off',
                    'set out',
                    'check out',
                    'check in',
                ],
                3,
                'check in يعني تسجيل الوصول في الفندق أو المطار، بينما check out يعني تسجيل المغادرة وتسليم المفتاح.',
                'medium'
            ),
            C::mcq(
                'p3en-e09-q23',
                23,
                'Choose the correct answer: Ibn Battuta\'s famous 14th-century book "Al-Rihla" is considered an early masterpiece of ...... .',
                [
                    'science fiction',
                    'travel literature',
                    'hotel itineraries',
                    'railway engineering',
                ],
                1,
                'كتاب «الرحلة» لابن بطوطة من أعظم وأقدم روائع أدب الرحلات (travel literature) الذي يوثق أسفاره عبر إفريقيا وآسيا وأوروبا.',
                'hard'
            ),
            C::mcq(
                'p3en-e09-q24',
                24,
                'Choose the correct answer: When the sandstorm grew stronger, the old desert caravan trail seemed to ...... under the sand.',
                [
                    'reappear',
                    'discover',
                    'disappear',
                    'revisit',
                ],
                2,
                'البادئة dis- تعطي عكس الفعل appear (يظهر) ليصبح disappear (يختفي)، وهو المعنى المناسب لاختفاء الطريق تحت الرمال.',
                'hard'
            ),
            C::tf(
                'p3en-e09-q25',
                25,
                'كلمة luggage (الأمتعة) اسم غير معدود في اللغة الإنجليزية، فلا تُجمع بإضافة s وتُعامل معاملة المفرد (مثل: My luggage is heavy).',
                true,
                'صحيح؛ luggage وbaggage من الأسماء غير المعدودة دائمًا، وإذا أردنا عَدّها نقول a piece of luggage أو two pieces of luggage.',
                'easy'
            ),
            C::tf(
                'p3en-e09-q26',
                26,
                'الفعل reach (يصل إلى) يجب أن يتبعه حرف الجر to قبل اسم المكان، مثل: We reached to Cairo at noon.',
                false,
                'خطأ؛ الفعل reach لا يأخذ أي حرف جر بعده أبدًا، والصواب: We reached Cairo at noon (بينما get تأخذ to: We got to Cairo).',
                'medium'
            ),
            C::tf(
                'p3en-e09-q27',
                27,
                'الصفات المنتهية بـ -ing مثل thrilling تصف الشيء أو التجربة المسببة للشعور، بينما الصفات المنتهية بـ -ed مثل thrilled تصف شعور الشخص نفسه.',
                true,
                'صحيح؛ نقول The adventure was thrilling (المغامرة مثيرة)، ونقول The travellers were thrilled (المسافرون متحمسون/سعداء جدًا).',
                'easy'
            ),
            C::tf(
                'p3en-e09-q28',
                28,
                'تُستخدم كلمة voyage لوصف رحلة قصيرة بالطائرة، بينما تُستخدم كلمة flight لوصف الرحلة البحرية الطويلة بالسفينة.',
                false,
                'خطأ؛ العكس هو الصحيح، فكلمة flight تعني رحلة جوية بالطائرة، بينما voyage تعني رحلة طويلة بالبحر أو في الفضاء.',
                'medium'
            ),
            C::tf(
                'p3en-e09-q29',
                29,
                'يُقصد بمصطلح setting في عناصر القصة المغزى الأخلاقي الذي يتعلمه القارئ في نهاية الحكاية.',
                false,
                'خطأ؛ setting تعني الإطار الزمني والمكاني للقصة (الزمان والمكان)، أما المغزى الأخلاقي فهو moral.',
                'hard'
            ),
            C::tf(
                'p3en-e09-q30',
                30,
                'في رواية Around the World in 80 Days للكاتب جول فيرن، تمثل العواصف وتأخر القطارات والمطاردة عنصر الصراع (conflict) الذي يواجهه البطل فيلياس فوج.',
                true,
                'صحيح؛ العقبات والتحديات التي تعترض هدف البطل في القصة تشكل عنصر الصراع (conflict) الذي يرفع التشويق حتى الذروة (climax).',
                'medium'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e09',
            'moe-p3-t2-en-e09',
            'Unit 11: مفردات ونصوص أدب الرحلات والقصص (Stories on the Move)',
            'المفردات والقراءة',
            self::UNIT_TITLE,
            'HyipViBLCAI',
            60,
            'More English - Mai Magedy',
            $contentAr,
            $mindmap,
            $questions
        );
    }

    /**
     * Lesson E10: Unit 11 — قواعد الماضي التام والروابط الزمنية (Past Perfect & Linkers)
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson10PastPerfectAndTimeLinkers(): array
    {
        $contentAr = <<<'MD'
## أولاً: تكوين زمن الماضي التام (Form of the Past Perfect Tense)

زمن **الماضي التام (Past Perfect)** يتكون من الفعل المساعد **`had`** مع جميع الضمائر (المفرد والجمع على حد سواء) يليه **التصريف الثالث للفعل (`p.p.`)**:

| الحالة (Form) | القاعدة التركيبية (Formula) | مثال تطبيقي (Example) |
| --- | --- | --- |
| **الإثبات (Affirmative)** | `Subject + had ('d) + p.p.` | She **had packed** (`She'd packed`) her luggage before the taxi arrived. |
| **النفي (Negative)** | `Subject + hadn't (had not) + p.p.` | They **hadn't booked** the tickets before reaching the station. |
| **السؤال بـ هل (Yes/No Q)** | `Had + Subject + p.p. ...?` | **Had** he **visited** Luxor before last winter? — *Yes, he had. / No, he hadn't.* |
| **السؤال بأداة استفهام (Wh-Q)** | `Wh-word + had + Subject + p.p. ...?` | Where **had** the explorers **stayed** before the storm hit? |
| **المبني للمجهول (Passive)** | `Object + had been + p.p.` | The boarding passes **had been printed** before we left home. |

---

## ثانيًا: المعنى الجوهري والخط الزمني (Core Meaning & Timeline)

نستخدم **الماضي التام** عندما يقع **حدثان في الماضي** أحدهما سبق الآخر وانتهى قبله:
- **الحدث الأول (الأقدم — Action 1)** ← يوضع في **الماضي التام (`had + p.p.`)**.
- **الحدث الثاني (الأحدث — Action 2)** ← يوضع في **الماضي البسيط (`V2` / `didn't + inf.`)**.

```text
  [الحدث الأول: أقدم]                 [الحدث الثاني: أحدث]              [الآن]
  Action 1: Past Perfect    ──────►   Action 2: Past Simple    ──────►   NOW
  (The train had left)                (I arrived at the station)
  غادر القطار أولاً (7:55)             وصلتُ المحطة ثانيًا (8:00)
```

> **مثال توضيحي:**
> *When I **arrived** at the harbour, the ferry **had already sailed**.*
> (السفينة أبحرت أولاً `had sailed` ← ثم وصلتُ أنا ثانيًا `arrived`، أي أنني فاتتني السفينة!).

---

## ثالثًا: جدول الروابط الزمنية الشامل (Master Table of Time Linkers)

| المجموعة | الروابط (Linkers) | الصيغة الكاملة (مع فاعل) | الصيغة المختصرة (بدون فاعل) |
| --- | --- | --- | --- |
| **Group A** | **After / As soon as / Once** | `After / As soon as / Once + Past Perfect, Past Simple` | `After + V-ing, Past Simple` / `Having + p.p., Past Simple` |
| **Group B** | **Before / By the time / When** | `Before / By the time / When + Past Simple, Past Perfect` | `Before + V-ing, Past Simple` |
| **Group C** | **until / till** | `Past Simple (غالبًا منفي) + until / till + Past Perfect` | — |
| **Group D** | **because / so / that's why** | `Past Simple + because + Past Perfect` **أو** `Past Perfect + so / that's why + Past Simple` | — |
| **By + Time** | **By + زمن ماضٍ** | `By + past time (2020 / yesterday / the age of 10), Past Perfect` | — |
| **Correlatives** | **no sooner ... than** / **hardly ... when** / **scarcely ... when** | `S + had + no sooner + p.p. + than + Past Simple` | **القلب للتوكيد:** `No sooner + had + S + p.p. + than + Past Simple` |

---

## رابعًا: شرح تفصيلي لمجموعات الروابط بالأمثلة

### 1) المجموعة A: `After` / `As soon as` / `Once` (بعد / بمجرد أن)
يلي هذه الروابط مباشرةً **الحدث الأول (الماضي التام)**، ثم يأتي **الحدث الثاني (الماضي البسيط)** — ويمكن أن تأتي في أول الجملة أو وسطها:
- **في أول الجملة**: ***After** he **had checked** in, he **walked** to Gate 5.*
- **في وسط الجملة**: *She **called** her parents **as soon as** the plane **had landed**.*
- ***Once** the storm **had ended**, the ships **left** the harbour.*

#### الصيغ المختصرة للمجموعة A (موضع سؤال مؤكد في الامتحان!):
1. **حذف الفاعل بعد `After`**: إذا لم يوجد فاعل بعد `After` نضع **`V-ing`** مباشرةً (بشرط توحد الفاعل في الشطرين):
   - *After **packing** his bags, Omar **called** a taxi.*
2. **بديل `After + S + had + p.p.` هو `Having + p.p.`** (للمعلوم) و **`Having been + p.p.`** (للمجهول):
   - ***Having bought** his ticket, he **boarded** the train.* (معلوم)
   - ***Having been checked**, the luggage **was loaded** onto the plane.* (مجهول)

### 2) المجموعة B: `Before` / `By the time` / `When` (قبل / بحلول وقت / عندما)
يلي هذه الروابط مباشرةً **الحدث الثاني (الماضي البسيط)**، ثم يأتي **الحدث الأول (الماضي التام)**:
- ***Before** we **reached** the hotel, we **had booked** two rooms online.*
- ***By the time** the rescue team **arrived**, the hikers **had built** a small shelter.*
- *The explorer **had written** three journals **before** he **returned** home.*

#### الصيغة المختصرة لـ `Before`:
- عند غياب الفاعل بعد `Before` مباشرةً، نستخدم **`Before + V-ing, Past Simple`**:
  - ***Before leaving** the hotel, the tourists **checked** out at reception.*

#### ملاحظة دقيقة على `When`:
الرابط `When` مرن حسب ترتيب الحدثين:
- *When I **arrived** at the station, the train **had left**.* ← القطار غادر أولاً ثم وصلتُ (فاتني القطار).
- *When I **arrived** at the station, the train **left**.* ← وصلتُ أولاً ثم تحرك القطار فورًا (لحقت به أو رأيته يتحرك).

### 3) المجموعة C: `until / till` (حتى)
القاعدة الذهبية: يأتي قبلها **ماضٍ بسيط غالبًا منفي (`didn't + inf.` / `wasn't` / `weren't` / `couldn't`)**، ويأتي بعدها **ماضٍ تام (`had + p.p.`)**:
- *He **didn't leave** the station **until** he **had bought** his ticket.*
- *She **couldn't board** the plane **till** she **had shown** her passport.*
- **انتبه للصيغة المجهولة مع `until`**:
  - *The passengers **weren't allowed** to board **until** their passports **had been checked**.*
- **وقد يأتي قبل `until` فعل مثبت يحمل معنى الانتظار أو الرفض**:
  - *The captain **refused** to sail **until** the fog **had cleared**.* / *We **waited** until the bus **had arrived**.*

### 4) المجموعة D: روابط السبب والنتيجة (`because` / `so` / `that's why`)
لأن **السبب** يحدث دائمًا **قبل النتيجة**:
- **النتيجة (ماضٍ بسيط) + `because / as / since` + السبب الأسبق (ماضٍ تام)**:
  - *She **missed** the train **because** she **had arrived** late.*
  - *The travellers **were** exhausted **because** they **had walked** all day.*
- **السبب الأسبق (ماضٍ تام) + `so / that's why / therefore` + النتيجة (ماضٍ بسيط)**:
  - *He **had lost** his map, **so** he **asked** a local guide for the route.*
  - *They **had prepared** an itinerary; **that's why** the trip **went** smoothly.*

### 5) قاعدة `By + وقت في الماضي`
أي تعبير يبدأ بـ `By` متبوعًا بسنة أو زمن ماضٍ (`By 2020`, `By yesterday evening`, `By the age of ten`, `By last Friday`) يوجب استخدام **الماضي التام (`had + p.p.`)**:
- ***By 1354**, Ibn Battuta **had visited** more than forty countries.*
- ***By the age of twelve**, she **had read** all of Jules Verne's novels.*

### 6) تراكيب التفوق: `No sooner ... than` / `Hardly ... when` / `Scarcely ... when`
تعني «لم يكد يفعل كذا حتى حدث كذا...»، ولها شكلان:
1. **الترتيب العادي (داخل الجملة بين `had` و `p.p.`)**:
   - *He **had no sooner arrived** at the airport **than** his flight **was announced**.*
   - *They **had hardly boarded** the ship **when** the storm **began**.*
2. **ترتيب القلب للتوكيد (عندما نبدأ الجملة بالرابط — Inversion)**:
   - ***No sooner had** he **arrived** at the airport **than** his flight **was announced**.*
   - ***Hardly had** they **boarded** the ship **when** the storm **began**.*
   - ***Scarcely had** she **opened** her diary **when** the lights **went** out.*

> **احفظ الثنائيات الإلزامية:** `no sooner` تأخذ **`than`** فقط! بينما `hardly` و `scarcely` تأخذان **`when`** فقط!

---

## خامسًا: فخاخ امتحان الشهادة الإعدادية (Common 3rd Prep Exam Traps)

1. **فخ `had had` (عندما يكون الفعل الأساسي هو `have`)**:
   - لا تتردد في كتابة `had had`؛ الأولى فعل مساعد والثانية التصريف الثالث من `have`!
   - *After the family **had had** dinner, they **looked** around the market.*
2. **فخ `After / Before` بوجود فاعل أو بدونه**:
   - بدون فاعل: *After **finishing** the tour, we rested.* / *Before **leaving**, check your luggage.*
   - بوجود فاعل: *After **we had finished** the tour, we rested.* (لا يصح أبدًا ~~After we finishing~~!).
3. **فخ النفي قبل `until`**:
   - بعد `didn't` نضع **المصدر** (`didn't go` — وليس ~~didn't went~~ ولا ~~hadn't gone~~).
   - *He **didn't travel** until he **had renewed** his passport.*
4. **فخ الحدث الماضي الواحد (Single Past Action)**:
   - إذا ذكرت الجملة حدثًا واحدًا فقط مع وقت محدد (`in 1872`, `yesterday`, `last month`) دون وجود `by` أو حدث ثانٍ، نستخدم **الماضي البسيط** وليس الماضي التام!
   - *Jules Verne **wrote** the novel in 1872.* (صحيح ✓) — ~~had written~~ (خطأ ✗).
5. **فخ الاختصار `'d`**:
   - إذا تبعها **تصريف ثالث (`p.p.`)** فهي **`had`**: *He'd already **left**.* (= He had left).
   - إذا تبعها **مصدر (`inf.`)** فهي **`would`**: *He'd **love** to visit Siwa.* (= He would love).
6. **فخ `After that` مقابل `Before that`**:
   - **`After that`** = «بعد ذلك» ← يسبقها ماضٍ تام ويتبعها ماضٍ بسيط: *He **had packed** his bag. **After that**, he **called** a taxi.*
   - **`Before that`** = «قبل ذلك» ← يسبقها ماضٍ بسيط ويتبعها ماضٍ تام: *He **called** a taxi. **Before that**, he **had packed** his bag.*

---

## سادسًا: تدريب محلول على سؤال التصحيح بين الأقواس (Complete with the Correct Form)
1. *After she (finish) her travel journal, she sent it to a magazine.* → **`had finished`**
2. *Before (board) the plane, passengers must show their passports.* → **`boarding`**
3. *The tourists didn't leave the museum until they (buy) some souvenirs.* → **`had bought`**
4. *By 2018, the explorer (cross) three deserts.* → **`had crossed`**
5. *No sooner (he / arrive) at the harbour than the ferry sailed.* → **`had he arrived`**
6. *The tickets (book) before we reached the railway station.* → **`had been booked`** (مبني للمجهول!)
MD;

        $mindmap = C::node(
            'e10-root',
            'Unit 11: Past Perfect & Time Linkers — الماضي التام والروابط',
            'زمن الماضي التام (had + p.p.) لترتيب حدثين في الماضي، مع جميع مجموعات الروابط الزمنية وفخاخ الامتحان.',
            [
                C::node(
                    'e10-b1',
                    'التكوين والمعنى الأساسي (Form & Meaning)',
                    'صياغة الماضي التام في المعلوم والمجهول وعلاقته بالماضي البسيط على الخط الزمني.',
                    [
                        C::node('e10-b1-1', 'الإثبات والنفي والسؤال', 'had + p.p. للإثبات، hadn\'t + p.p. للنفي، Had + Subject + p.p.? للسؤال مع جميع الضمائر.'),
                        C::node('e10-b1-2', 'المبني للمجهول (Passive)', 'Object + had been + p.p. مثل: The tickets had been booked before we left.'),
                        C::node('e10-b1-3', 'الخط الزمني (Action 1 → Action 2)', 'الحدث الأول الأقدم يأخذ Past Perfect (had + p.p.)، والحدث الثاني الأحدث يأخذ Past Simple.'),
                    ]
                ),
                C::node(
                    'e10-b2',
                    'المجموعة A: After / As soon as / Once',
                    'الروابط التي يليها الحدث الأول (الماضي التام) مباشرةً، وصيغها المختصرة بدون فاعل.',
                    [
                        C::node('e10-b2-1', 'القاعدة الكاملة (مع فاعل)', 'After / As soon as / Once + Past Perfect (had + p.p.), Past Simple.'),
                        C::node('e10-b2-2', 'بدون فاعل (After + V-ing)', 'عند غياب الفاعل بعد After نستخدم V-ing مباشرةً: After packing his bags, he left.'),
                        C::node('e10-b2-3', 'صيغة Having (+ p.p.)', 'Having + p.p., Past Simple للمعلوم (Having booked...)، وHaving been + p.p. للمجهول.'),
                    ]
                ),
                C::node(
                    'e10-b3',
                    'المجموعة B: Before / By the time / When',
                    'الروابط التي يليها الحدث الثاني (الماضي البسيط)، بالإضافة إلى دلالة By + وقت ماضٍ.',
                    [
                        C::node('e10-b3-1', 'القاعدة الكاملة (مع فاعل)', 'Before / By the time / When + Past Simple, Past Perfect (had + p.p.).'),
                        C::node('e10-b3-2', 'بدون فاعل (Before + V-ing)', 'عند غياب الفاعل بعد Before نستخدم V-ing: Before leaving the hotel, we checked out.'),
                        C::node('e10-b3-3', 'قاعدة By + وقت ماضٍ ومرونة When', 'By 2020 / By yesterday تأخذ الماضي التام دائمًا، وWhen يتغير معناها حسب وجود had + p.p.'),
                    ]
                ),
                C::node(
                    'e10-b4',
                    'المجموعتان C و D: until / because / so',
                    'ربط النفي بـ until/till وربط السبب الأسبق بالنتيجة الأحدث.',
                    [
                        C::node('e10-b4-1', 'قاعدة until / till', 'Past Simple منفي (didn\'t + inf. / wasn\'t / couldn\'t) + until/till + Past Perfect.'),
                        C::node('e10-b4-2', 'المجهول مع until', 'The passengers weren\'t allowed to board until their passports had been checked.'),
                        C::node('e10-b4-3', 'السبب والنتيجة (because / so)', 'Past Simple + because + Past Perfect (السبب الأقدم)، أو Past Perfect + so / that\'s why + Past Simple.'),
                    ]
                ),
                C::node(
                    'e10-b5',
                    'التراكيب المتقدمة وفخاخ الامتحان',
                    'تراكيب No sooner / Hardly / Scarcely وأشهر أخطاء طلاب الثالث الإعدادي.',
                    [
                        C::node('e10-b5-1', 'No sooner ... than / Hardly ... when', 'No sooner تقترن دائمًا بـ than، بينما Hardly وScarcely تقترنان بـ when في الجملة الخبرية.'),
                        C::node('e10-b5-2', 'القلب للتوكيد (Inversion)', 'عند البدء بالرابط نقدم had على الفاعل: No sooner had he arrived than the train left.'),
                        C::node('e10-b5-3', 'فخاخ الامتحان (Traps)', 'فخ had had، الحدث الماضي الواحد (Past Simple فقط)، الفرق بين \'d=had و\'d=would، وAfter that/Before that.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e10-q01',
                1,
                'Choose the correct answer: After the travellers ...... their luggage, they walked to the boarding gate.',
                [
                    'pack',
                    'were packing',
                    'had packed',
                    'have packed',
                ],
                2,
                'تتبع After (مع وجود فاعل) بزمن الماضي التام (had + p.p.) للتعبير عن الحدث الأول، ثم الماضي البسيط (walked) للحدث الثاني.',
                'easy'
            ),
            C::mcq(
                'p3en-e10-q02',
                2,
                'Choose the correct answer: Before the ship left the harbour, the captain ...... the weather forecast carefully.',
                [
                    'had checked',
                    'checks',
                    'has checked',
                    'was checking',
                ],
                0,
                'جاء بعد Before ماضٍ بسيط (left) وهو الحدث الثاني، فيكون الشطر الآخر (فحص الطقس) هو الحدث الأول في الماضي التام: had checked.',
                'easy'
            ),
            C::mcq(
                'p3en-e10-q03',
                3,
                'Choose the correct answer: Omar ...... to bed until he had finished writing his travel diary.',
                [
                    'hadn\'t gone',
                    'doesn\'t go',
                    'won\'t go',
                    'didn\'t go',
                ],
                3,
                'مع until / till يأتي قبلها ماضٍ بسيط منفي (didn\'t + المصدر: didn\'t go) ويأتي بعدها ماضٍ تام (had finished).',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q04',
                4,
                'Choose the correct answer: By the time we arrived at the railway station, the express train ...... .',
                [
                    'leaves',
                    'had already left',
                    'has already left',
                    'is leaving',
                ],
                1,
                'قاعدة By the time + Past Simple (arrived), Past Perfect (had already left) لأن القطار غادر قبل وصولنا.',
                'easy'
            ),
            C::mcq(
                'p3en-e10-q05',
                5,
                'Choose the correct answer: As soon as Sara ...... her lost passport, she felt much calmer.',
                [
                    'had found',
                    'finds',
                    'will find',
                    'has found',
                ],
                0,
                'تعمل As soon as مثل After؛ يليها الحدث الأول في الماضي التام (had found) ثم الحدث الثاني في الماضي البسيط (felt).',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q06',
                6,
                'Choose the correct answer: After ...... the ancient fortress, the tourists took photos by the harbour.',
                [
                    'had visited',
                    'visited',
                    'visiting',
                    'visit',
                ],
                2,
                'لا يوجد فاعل بعد After مباشرةً، ولذلك نطبق القاعدة المختصرة: After + V-ing → After visiting.',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q07',
                7,
                'Choose the correct answer: ...... his boarding pass, Karim walked straight towards Gate 4.',
                [
                    'Printed',
                    'Having printed',
                    'After printed',
                    'Having printing',
                ],
                1,
                'تُستخدم الصيغة Having + p.p. (Having printed) كبديل مختصر لـ After he had printed عندما يكون الفاعل واحدًا في الشطرين.',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q08',
                8,
                'Choose the correct answer: Nadia missed her flight to Aswan because she ...... to set her alarm clock.',
                [
                    'forgets',
                    'has forgotten',
                    'was forgetting',
                    'had forgotten',
                ],
                3,
                'بعد because نضع السبب الأسبق زمنيًا في الماضي التام (had forgotten) بينما النتيجة الأحدث (missed) في الماضي البسيط.',
                'easy'
            ),
            C::mcq(
                'p3en-e10-q09',
                9,
                'Choose the correct answer: By 1354, the great Moroccan explorer Ibn Battuta ...... across Africa, Asia, and parts of Europe.',
                [
                    'travels',
                    'has travelled',
                    'had travelled',
                    'is travelling',
                ],
                2,
                'التعبير By + سنة ماضية (By 1354) من أبرز العلامات الدالة على الماضي التام (had travelled).',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q10',
                10,
                'Choose the correct answer: Before ...... out of the hotel, the guests paid their bill at reception.',
                [
                    'checking',
                    'checked',
                    'had checked',
                    'to check',
                ],
                0,
                'عند عدم وجود فاعل بعد Before نستخدم V-ing مباشرةً (Before checking out).',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q11',
                11,
                'Choose the correct answer: After the explorers ...... a quick breakfast, they set out across the valley.',
                [
                    'have had',
                    'had have',
                    'were had',
                    'had had',
                ],
                3,
                'الفعل الأساسي هنا هو have (يتناول)، وتصريفه الثالث had؛ لذلك الماضي التام منه هو had (مساعد) + had (تصريف ثالث) = had had.',
                'hard'
            ),
            C::mcq(
                'p3en-e10-q12',
                12,
                'Choose the correct answer: All the suitcases ...... onto the coach before the tourists arrived.',
                [
                    'had loaded',
                    'had been loaded',
                    'were loading',
                    'have been loaded',
                ],
                1,
                'الجملة مبنية للمجهول في الماضي التام (الحقائب تُحمَّل ولا تُحمِّل)، فالصيغة الصحيحة هي had been + p.p. → had been loaded.',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q13',
                13,
                'Choose the correct answer: The passengers weren\'t allowed to board the plane until their passports ...... .',
                [
                    'had been checked',
                    'had checked',
                    'were checking',
                    'have been checked',
                ],
                0,
                'بعد until نحتاج ماضيًا تامًا، ولأن جوازات السفر (passports) مفعول به يُفحَص، نستخدم المبني للمجهول: had been checked.',
                'hard'
            ),
            C::mcq(
                'p3en-e10-q14',
                14,
                'Choose the correct answer: The tour guide had no sooner opened the map ...... a strong wind blew it away.',
                [
                    'when',
                    'until',
                    'before',
                    'than',
                ],
                3,
                'التركيب القياسي الثابت هو no sooner ... than (وليس when)، بينما hardly وscarcely تأخذان when.',
                'hard'
            ),
            C::mcq(
                'p3en-e10-q15',
                15,
                'Choose the correct answer: No sooner ...... at the island than the rain started pouring heavily.',
                [
                    'the boat had arrived',
                    'did the boat arrived',
                    'had the boat arrived',
                    'the boat arrived',
                ],
                2,
                'عند البدء بـ No sooner نطبق قاعدة القلب (Inversion) بتقديم had على الفاعل: No sooner + had + Subject + p.p. + than.',
                'hard'
            ),
            C::mcq(
                'p3en-e10-q16',
                16,
                'Choose the correct answer: Hardly had we reached the mountain summit ...... thick fog covered the view.',
                [
                    'than',
                    'when',
                    'while',
                    'since',
                ],
                1,
                'الرابط الثابت مع Hardly وScarcely هو when (Hardly had + S + p.p. + when + Past Simple).',
                'hard'
            ),
            C::mcq(
                'p3en-e10-q17',
                17,
                'Choose the correct answer: They ...... their train tickets weeks earlier, so they got the best seats.',
                [
                    'book',
                    'have booked',
                    'are booking',
                    'had booked',
                ],
                3,
                'قبل so يأتي السبب الأقدم زمنيًا في الماضي التام (had booked)، وبعد so تأتي النتيجة في الماضي البسيط (got).',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q18',
                18,
                'Choose the correct answer: The French author Jules Verne ...... "Around the World in 80 Days" in 1872.',
                [
                    'published',
                    'had published',
                    'has published',
                    'was publishing',
                ],
                0,
                'فخ امتحاني شهير: الجملة تذكر حدثًا ماضيًا واحدًا فقط مع سنة محددة (in 1872) دون by أو حدث ثانٍ، فنستخدم الماضي البسيط published لا الماضي التام.',
                'hard'
            ),
            C::mcq(
                'p3en-e10-q19',
                19,
                'Choose the correct answer: Once the desert storm ......, the caravan continued its journey north.',
                [
                    'passes',
                    'had passed',
                    'has passed',
                    'is passing',
                ],
                1,
                'الرابط Once (بمجرد أن) ينتمي للمجموعة A مثل After وAs soon as، فيليه الماضي التام (had passed) ثم الماضي البسيط (continued).',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q20',
                20,
                'Choose the correct answer: ...... your cousins ever visited Luxor before their school excursion last winter?',
                [
                    'Did',
                    'Have',
                    'Had',
                    'Were',
                ],
                2,
                'السؤال يسأل عن حدث وقع قبل وقت ماضٍ آخر (before ... last winter) ويحتوي على التصريف الثالث visited، لذا نبدأ بـ Had.',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q21',
                21,
                'Choose the correct answer: When Mona arrived at the cinema, the film ......, so she missed the opening scene.',
                [
                    'starts',
                    'was starting',
                    'has started',
                    'had already started',
                ],
                3,
                'جملة so she missed the opening scene تثبت أن الفيلم بدأ قبل وصول منى (الحدث الأول)، لذلك نختار الماضي التام had already started.',
                'hard'
            ),
            C::mcq(
                'p3en-e10-q22',
                22,
                'Correct the verb in brackets: The coach driver didn\'t start the engine until all passengers (fasten) their seatbelts.',
                [
                    'had fastened',
                    'fasten',
                    'have fastened',
                    'were fastening',
                ],
                0,
                'في قاعدة didn\'t + inf. + until + Past Perfect، يوضع الفعل بين الأقواس في الماضي التام: had fastened.',
                'medium'
            ),
            C::mcq(
                'p3en-e10-q23',
                23,
                'Choose the correct answer: Karim had booked a hotel room online. ......, he received a confirmation email.',
                [
                    'Before that',
                    'Until',
                    'After that',
                    'By the time',
                ],
                2,
                'الجملة الأولى ماضٍ تام (الحدث الأول) والثانية ماضٍ بسيط (الحدث الثاني)، والرابط الصحيح الذي يفصل بينهما بمعنى «بعد ذلك» هو After that.',
                'hard'
            ),
            C::mcq(
                'p3en-e10-q24',
                24,
                'Correct the words in brackets: (Have / read) the whole adventure novel, Youssef wrote a brilliant review.',
                [
                    'Had read',
                    'Having read',
                    'Having reading',
                    'After read',
                ],
                1,
                'لربط جملتين لهما نفس الفاعل في بداية الجملة بدلًا من After he had read، نستخدم التركيب المختصر: Having + p.p. → Having read.',
                'hard'
            ),
            C::tf(
                'p3en-e10-q25',
                25,
                'عند وقوع حدثين في الماضي، نضع الحدث الثاني (الأحدث) في زمن الماضي التام (had + p.p.) ونضع الحدث الأول (الأقدم) في زمن الماضي البسيط.',
                false,
                'خطأ؛ العكس تمامًا هو الصحيح: الحدث الأول (الأقدم) يوضع في الماضي التام (had + p.p.)، والحدث الثاني (الأحدث) يوضع في الماضي البسيط.',
                'easy'
            ),
            C::tf(
                'p3en-e10-q26',
                26,
                'إذا جاءت After أو Before بدون فاعل بعدها مباشرةً (مع توحد فاعل الجملتين)، فإنها تُتبع بالفعل مضافًا إليه -ing (مثل: After arriving / Before leaving).',
                true,
                'صحيح؛ عند حذف الفاعل بعد After أو Before نستخدم V-ing مباشرةً بدلًا من الجملة الكاملة.',
                'easy'
            ),
            C::tf(
                'p3en-e10-q27',
                27,
                'الصيغة الصحيحة للمبني للمجهول في زمن الماضي التام هي Object + had been + p.p. (مثل: The itinerary had been planned).',
                true,
                'صحيح؛ يُبنى الماضي التام للمجهول بإضافة been بين had والتصريف الثالث للفعل (had been + p.p.).',
                'medium'
            ),
            C::tf(
                'p3en-e10-q28',
                28,
                'يُستخدم التركيب Hardly ... than مع كلمة than تمامًا مثل التركيب No sooner ... than.',
                false,
                'خطأ؛ no sooner هي الوحيدة التي تقترن بـ than، أما hardly وscarcely فيقترنان دائمًا بـ when.',
                'medium'
            ),
            C::tf(
                'p3en-e10-q29',
                29,
                'التعبير الزمني By + وقت أو سنة في الماضي (مثل By 2020 أو By yesterday evening) يُعد علامة مباشرة على استخدام زمن الماضي التام (had + p.p.).',
                true,
                'صحيح؛ لأن By + زمن ماضٍ تعني «بحلول ذلك الوقت في الماضي كان الحدث قد اكتمل بالفعل»، فتتطلب الماضي التام.',
                'medium'
            ),
            C::tf(
                'p3en-e10-q30',
                30,
                'الجملة التالية صحيحة نحويًا: "He didn\'t went out until he had packed his suitcase."',
                false,
                'خطأ؛ لأن الفعل المساعد didn\'t يجب أن يتبعه الفعل في المصدر (didn\'t go) وليس التصريف الثاني went.',
                'hard'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e10',
            'moe-p3-t2-en-e10',
            'Unit 11: قواعد الماضي التام والروابط الزمنية (Past Perfect & Linkers)',
            'القواعد اللغوية',
            self::UNIT_TITLE,
            'NxUu5JYBntk',
            36,
            'مستر انجليزى',
            $contentAr,
            $mindmap,
            $questions
        );
    }
}
