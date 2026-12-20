<?php

namespace App\Support\Ministry\Prep3Term2English;

use App\Support\Ministry\Prep3Term2EnglishCatalog as C;

/**
 * Unit 8 of Egyptian MOE 3rd Preparatory Term 2 English (2026 New Curriculum):
 * Unit 8: Cultures and Traditions — الثقافات والتقاليد
 *  - p3-t2-en-e03: Cultures Vocabulary & Reading (المفردات والقراءة)
 *  - p3-t2-en-e04: Relative Clauses Grammar (قواعد ضمائر الوصل)
 */
final class Unit8CulturesData
{
    private const UNIT_TITLE = 'Unit 8: Cultures and Traditions — الثقافات والتقاليد';

    /**
     * @return list<array{lesson: array<string, mixed>, exam: array<string, mixed>}>
     */
    public static function bundles(): array
    {
        return [
            self::lesson03CulturesVocabularyAndReading(),
            self::lesson04RelativeClausesGrammar(),
        ];
    }

    /**
     * Lesson p3-t2-en-e03: Unit 8 Cultures Vocabulary & Reading
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson03CulturesVocabularyAndReading(): array
    {
        $contentAr = <<<'MD'
## أولاً: المفردات الأساسية للثقافات والعادات والتقاليد (Key Vocabulary)
تتناول الوحدة الثامنة **الثقافات والتقاليد العالمية والمصرية (`Cultures and Traditions`)**، وتركّز على مفردات التراث والاحتفالات والضيافة وآداب السلوك والهوية. احفظ هذه الكلمات بمعانيها وتوظيفها في السياق:

### 1. الثقافة والتراث والهوية (Culture, Heritage & Identity)
| الكلمة (Word) | النوع (POS) | المعنى بالعربية | مثال توضيحي (Example) |
|---|---|---|---|
| **culture** | n. | ثقافة / حضارة | Egypt has a rich and ancient **culture**. |
| **cultural** | adj. | ثقافي | Cairo hosts many **cultural** events every year. |
| **tradition** | n. | تقليد موروث | Family gatherings on Eid are a wonderful **tradition**. |
| **traditional** | adj. | تقليدي / تراثي | Tourists enjoy tasting **traditional** Egyptian dishes. |
| **custom** | n. | عادة اجتماعية | Taking off shoes indoors is a Japanese **custom**. |
| **heritage** | n. | تراث (تاريخي وثقافي) | We must protect our national **heritage**. |
| **folklore** | n. | فلكلور / تراث شعبي | Nubian **folklore** includes lively songs and dances. |
| **identity** | n. | هوية | Language and customs shape our cultural **identity**. |
| **diversity** | n. | تنوّع / اختلاف ثري | Cultural **diversity** makes the world more interesting. |
| **multicultural** | adj. | متعدد الثقافات | London is a vibrant **multicultural** city. |
| **generation** | n. | جيل | Older **generations** teach young people family values. |
| **ancestor** | n. | سَلَف / جد قديم | Our **ancestors** built the Great Pyramids of Giza. |
| **preserve** | v. | يحافظ على / يصون | Museums help **preserve** historical treasures. |
| **pass down** | ph. v. | يورِّث / ينقل عبر الأجيال | Folk tales are **passed down** from parents to children. |

### 2. الاحتفالات والمهرجانات والفنون التراثية (Festivals, Celebrations & Arts)
| الكلمة (Word) | النوع (POS) | المعنى بالعربية | مثال توضيحي (Example) |
|---|---|---|---|
| **festival** | n. | مهرجان / عيد موسمي | Sham El-Nessim is a joyful spring **festival**. |
| **celebrate** | v. | يحتفل بـ | Egyptians **celebrate** the start of spring outdoors. |
| **celebration** | n. | احتفال | The street **celebration** lasted until midnight. |
| **ceremony** | n. | مراسم / طقوس رسمية | The Japanese tea **ceremony** is peaceful and formal. |
| **costume** | n. | زي تقليدي / تنكري | Performers wore colourful **costumes** during the show. |
| **cuisine** | n. | مطبخ (أطباق شعبية) | Egyptian **cuisine** is famous for koshary and falafel. |
| **lantern** | n. | فانوس | Children carry glowing **lanterns** during Ramadan. |
| **parade** | n. | موكب / استعراض احتفالي | A colourful **parade** marched through the city centre. |
| **fireworks** | n. (pl.) | ألعاب نارية | Bright **fireworks** lit up the night sky on New Year's Eve. |
| **monument** | n. | أثر / نصب تذكاري | Abu Simbel is a world-famous Egyptian **monument**. |
| **handicraft** | n. | حرفة يدوية | Aswan markets sell beautiful Nubian **handicrafts**. |
| **souvenir** | n. | هدية تذكارية | I bought a small wooden camel as a **souvenir**. |

### 3. الضيافة والاحترام وآداب السلوك (Hospitality, Respect & Etiquette)
| الكلمة (Word) | النوع (POS) | المعنى بالعربية | مثال توضيحي (Example) |
|---|---|---|---|
| **hospitality** | n. | كرم الضيافة | Egyptians are well known for their warm **hospitality**. |
| **respect** | n. / v. | احترام / يحترم | We should always **respect** other people's beliefs. |
| **greeting** | n. | تحية | A warm smile is the simplest **greeting** everywhere. |
| **bow** | v. / n. | ينحني تحيةً / انحناءة | In Japan, people **bow** politely when they meet. |
| **shake hands** | v. phrase | يصافح باليد | Guests usually **shake hands** when introduced. |
| **etiquette** | n. | إتيكيت / آداب السلوك | Good table **etiquette** shows politeness and care. |

---

## ثانياً: المترادفات والمتضادات (Synonyms & Antonyms)
سؤال المترادف (`synonym` / `same meaning`) والمضاد (`antonym` / `opposite`) من الثوابت الأساسية في ورقة امتحان الشهادة الإعدادية:

| الكلمة (Word) | المعنى | المرادف (Synonym) | المضاد (Antonym) |
|---|---|---|---|
| **traditional** | تقليدي / موروث | customary / classic / conventional | **modern** / contemporary / new |
| **similar** | متشابه | alike / comparable | **different** / diverse / distinct |
| **polite** | مؤدب / مهذب | respectful / courteous / well-mannered | **rude** / impolite / disrespectful |
| **preserve** | يحافظ على / يصون | protect / keep / save / maintain | **destroy** / damage / ruin / neglect |
| **famous** | مشهور / معروف | well-known / celebrated / popular | **unknown** / obscure / unfamiliar |
| **local** | محلي / وطني | native / regional / national | **international** / global / foreign |
| **respect** (v.) | يحترم | admire / honour / appreciate | **disrespect** / insult / ignore |
| **ancient** | قديم جدًا / عريق | very old / historic / antique | **modern** / recent / new |

---

## ثالثاً: البادئات واللاحقات (Prefixes & Suffixes)
فهم البادئات (التي تضاف لبداية الكلمة) واللاحقات (التي تضاف لنهايتها) يساعدك في اشتقاق الكلمات وتخمين المعاني داخل قطعة الفهم وسؤال الاختياري:

| البادئة / اللاحقة | الوظيفة اللغوية (Function) | أمثلة من الوحدة (Examples) |
|---|---|---|
| **`-al`** | تحوّل الاسم إلى **صفة** | `culture → cultural` / `tradition → traditional` / `nation → national` |
| **`-tion` / `-ation`** | تحوّل الفعل إلى **اسم** | `celebrate → celebration` / `preserve → preservation` / `decorate → decoration` |
| **`-ity`** | تحوّل الصفة إلى **اسم مجرد** | `diverse → diversity` / `hospitable → hospitality` / `national → nationality` |
| **`-ful`** | تكوّن **صفة** بمعنى «مليء بـ» | `respect → respectful` / `colour → colourful` / `wonder → wonderful` |
| **`-less`** | تكوّن **صفة** بمعنى «بلا / عديم الـ» | `care → careless` / `end → endless` / `harm → harmless` |
| **`multi-`** | بادئة تعني **«متعدد»** | `multicultural` (متعدد الثقافات) / `multilingual` (متعدد اللغات) |
| **`inter-`** | بادئة تعني **«بين / دولي»** | `international` (دولي) / `intercultural` (بين الثقافات) / `interact` (يتفاعل) |
| **`un-`** | بادئة تعطي **عكس الصفة** | `known → unknown` / `usual → unusual` / `friendly → unfriendly` |
| **`dis-`** | بادئة تعطي **عكس الفعل أو الاسم** | `respect → disrespect` / `agree → disagree` / `appear → disappear` |

---

## رابعاً: ملاحظات لغوية وفروق دقيقة هامة (Important Language Notes)

### 1. الفرق بين `custom` و `habit` و `tradition`
- **`habit` (عادة شخصية فردية)**: سلوك يكرره **الفرد** في حياته اليومية.
  - *Example:* Drinking a glass of water every morning is a healthy **habit**.
- **`custom` (عادة اجتماعية)**: سلوك متعارف عليه بين أفراد **مجتمع أو شعب** في مواقف معينة (مثل التحية والضيافة).
  - *Example:* Bowing when greeting elders is a polite **custom** in Japan.
- **`tradition` (تقليد عريق موروث)**: عادة ومعتقدات وطقوس **تنتقل عبر الأجيال** وتشكّل جزءًا من التراث.
  - *Example:* Colouring eggs on Sham El-Nessim is an ancient Egyptian **tradition**.

### 2. الفرق بين `festival` و `feast` و `celebration`
- **`festival` (مهرجان / عيد موسمي أو ثقافي)**: احتفال عام يضم أنشطة فنية أو ثقافية أو موسمية.
  - *Example:* Cairo International Film **Festival** attracts guests from around the world.
- **`feast` (عيد ديني أو وليمة كبيرة)**: يُطلق على الأعياد الدينية الكبرى أو مأدبة طعام فاخرة.
  - *Example:* Families prepared a huge wedding **feast** for all the neighbours.
- **`celebration` (احتفال عام أو خاص)**: مناسبة سعيدة نحتفل فيها بنجاح أو عيد أو ذكرى.
  - *Example:* Everyone enjoyed the New Year **celebration** in the main square.

### 3. الفخ الإملائي والنطقي الشهير: `costume` مقابل `custom`
- **`costume`** (بحرف `o` وتنتهي بـ `e`): **زي تقليدي أو تنكري** يُرتدى في المهرجانات أو المسرحيات.
  - *Example:* The folk dancers wore traditional Nubian **costumes**.
- **`custom`** (بحرف `u` وبلا `e`): **عادة اجتماعية**.
  - *Example:* Offering tea to visitors is a common Egyptian **custom**.

### 4. الفرق بين `wear` و `dress` و `put on`
- **`wear` + قطعة ملابس**: **يرتدي (وصف الحالة المستمرة)** — يأتي بعدها اسم الملابس مباشرة.
  - *Example:* She is **wearing** a traditional embroidered scarf today.
- **`put on` + قطعة ملابس**: **يرتدي / يلبس (الفعل اللحظي للبس)**.
  - *Example:* **Put on** your jacket before going out to the parade.
- **`dress`**: لا يتبعها اسم ملابس مباشرة! تُستخدم بثلاث صور:
  - `dress + person` (يُلبِس شخصًا): *The mother **dressed** her child quickly.*
  - `dress up` (يتأنق لمناسبة / يتنكر): *Children love to **dress up** for festivals.*
  - `be dressed in + clothes` (يرتدي): *The host was **dressed in** a white galabeya.*

### 5. الفرق بين `take place` و `take part in`
- **`take place` (= `happen`)**: **يحدث / يُقام** (فعل لازم لا يأخذ مفعولاً **ولا يُبنى للمجهول أبدًا**).
  - *Example:* The cultural festival **takes place** in Aswan every February. *(❌ خطأ: is taken place)*
- **`take part in` (= `participate in / share in`)**: **يشارك في** حدث أو نشاط.
  - *Example:* Over fifty artists **took part in** the handicrafts exhibition.

### 6. الفرق بين `proud of` و `proud to`
- **`be proud of` + اسم / ضمير / `V-ing`**: فخور بـ...
  - *Example:* Egyptians are **proud of** their great heritage. / He is **proud of** preserving his grandfather's craft.
- **`be proud to` + مصدر (`inf.`)**: فخور بأن يفعل...
  - *Example:* We are **proud to** welcome visitors from all cultures.

---

## خامساً: ملخص نصوص القراءة — تقاليد مصرية وعالمية (Reading Overview)
تستعرض نصوص الوحدة الثامنة نماذج مشرقة من التراث المصري والثقافات العالمية لترسيخ قيمة احترام التنوع الثقافي (`cultural diversity`):

### 1. شم النسيم في مصر (Sham El-Nessim — Egyptian Spring Festival)
- يُعد **شم النسيم** أقدم احتفال ربيعي في التاريخ، إذ يعود إلى **المصريين القدماء (الفراعنة)** منذ آلاف السنين، ويُحتفل به كل عام في فصل الربيع ليرمز إلى تجدد الحياة (`renewal of life`).
- من أبرز مظاهره: خروج العائلات إلى الحدائق العامة وشواطئ النيل، و**تلوين البيض (`colouring eggs`)** بألوان مبهجة، وتناول أطعمة تقليدية مثل الأسماك المملحة (`salted fish` — الفسيخ والرنجة) والبصل الأخضر (`green onions`) والترمس.

### 2. التراث النوبي الأصيل (Nubian Heritage in Southern Egypt)
- تتميز النوبة في جنوب مصر (أسوان) بـ **البيوت الملونة (`brightly painted houses`)** المزينة بالرسوم الهندسية والرموز الشعبية، وبموسيقاها الفلكلورية (`Nubian folklore`) وأزيائها التراثية الزاهية.
- يشتهر أهل النوبة بـ **الحرف اليدوية (`handicrafts`)** مثل السلال المنسوجة من سعف النخيل والفخار والمشغولات اليدوية، وبـ **كرم الضيافة (`warm hospitality`)** الذي **يُورَّث من جيل إلى جيل (`passed down from generation to generation`)**.

### 3. طقوس الشاي اليابانية وآداب التحية (Japanese Tea Ceremony & Bowing)
- في اليابان، تُعد **مراسم الشاي (`Japanese tea ceremony`)** تقليدًا فنيًا راقيًا يقوم على الهدوء والانسجام والاحترام والضيافة، حيث يُحضَّر شاي الماتشا الأخضر بخطوات دقيقة.
- من أشهر قواعد **الإتيكيت الياباني (`Japanese etiquette`)**: **الانحناء (`bowing`)** عند التحية (ويزداد عمق الانحناء كلما زاد التقدير والاحترام)، وخلع الأحذية عند مدخل المنزل للحفاظ على النظافة واحترام أهل البيت.

### 4. السنة الصينية الجديدة (Chinese New Year / Spring Festival)
- يُعد **رأس السنة الصينية** أكبر مهرجان تقليدي في الصين وعدة دول آسيوية؛ إذ تستعد العائلات بتنظيف البيوت وتزيين الشوارع بـ **الفوانيس الحمراء (`red lanterns`)** لأن اللون الأحمر يرمز للحظ السعيد والبركة.
- تشهد الاحتفالات **مواكب ضخمة (`parades`)** تضم رقصة التنين والأسد، وتُضاء السماء بـ **الألعاب النارية (`fireworks`)**، وتجتمع الأجيال حول مائدة عشاء لمّ الشمل لتبادل التهاني والمظاريف الحمراء.

---

## سادساً: مهارات المحادثة وكتابة الفقرة (Dialogue & Paragraph Writing)

### 1. إرشادات سؤال المحادثة (Dialogue Tips)
عند حل محادثة حول الثقافات والتقاليد، اقرأ الحوار كاملاً أولاً لتحديد الزمن (`Present Simple` للحديث عن العادات والتقاليد) ثم انتبه لأدوات الاستفهام المتكررة:
- للسؤال عن موعد المهرجان: **`When does Sham El-Nessim take place?`** → *It takes place in spring.*
- للسؤال عن طريقة الاحتفال: **`How do people celebrate it?`** → *They go to parks, colour eggs, and eat traditional food.*
- للسؤال عن آداب التحية في دولة: **`How do people greet each other in Japan?`** → *They usually bow politely.*
- للتعبير عن الفخر والاحترام: **`Why is it important to preserve our heritage?`** → *Because it protects our cultural identity for future generations.*

### 2. فقرة نموذجية عن التقاليد والثقافة المصرية (Model Paragraph — ~110 words)
> **Egyptian Traditions and Culture**
> Egypt is famous around the world for its rich culture and ancient heritage. Our ancestors passed down wonderful traditions that still shape our national identity today. One of the oldest festivals is Sham El-Nessim, which takes place every spring. Families gather in parks, colour eggs, and enjoy traditional Egyptian cuisine. In southern Egypt, Nubian heritage shines through brightly painted houses, lively folklore, and beautiful handicrafts. Moreover, Egyptians are widely respected for their warm hospitality and polite greetings to every guest. Preserving our local customs while respecting cultural diversity helps connect past and future generations. Indeed, every Egyptian feels proud of this unique heritage.

---

## سابعاً: أشهر فخاخ امتحانات الشهادة الإعدادية (Exam Traps)
1. **فخ `costume` ضد `custom`**: إذا كان الكلام عن **الملابس والأزياء** فاختر `costume`، أما إذا كان عن **السلوك والعادة المجتمعية** فاختر `custom`.
2. **فخ `take place` في المبني للمجهول**: لا تقل أبدًا `The festival is taken place` ❌؛ الصحيح دائمًا معلوم: `The festival takes place` ✅.
3. **فخ `dress` مع اسم الملابس**: لا تقل `She dressed a colourful dress` ❌؛ الصحيح `She wore a colourful dress` أو `She was dressed in a colourful dress` ✅.
4. **فخ `proud of` ضد `proud to`**: بعد `of` يأتي **اسم أو `V-ing`** (`proud of visiting`)، وبعد `to` يأتي **المصدر** (`proud to visit`).
5. **فخ البادئات واللاحقات**: `culture` (اسم) ← `cultural` (صفة) ← `multicultural` (صفة بمعنى متعدد الثقافات)؛ ولا تخلط بين `preserve` (يحافظ) و`destroy` (يدمر).
MD;

        $mindmap = C::node(
            'e03-root',
            'Unit 8: Cultures & Traditions — الثقافات والتقاليد',
            'خريطة شاملة لمفردات التراث والمهرجانات والمترادفات والبادئات والفروق اللغوية ونصوص القراءة والكتابة.',
            [
                C::node(
                    'e03-b1',
                    'مفردات الثقافة والتراث (Key Vocabulary)',
                    'الكلمات المحورية للثقافة والهوية والمهرجانات والضيافة وآداب السلوك.',
                    [
                        C::node('e03-b1-1', 'الثقافة والهوية (Culture & Identity)', 'culture, heritage, folklore, identity, diversity, multicultural, ancestor, generation, preserve, pass down.'),
                        C::node('e03-b1-2', 'المهرجانات والفنون (Festivals & Arts)', 'festival, celebrate, celebration, ceremony, costume, cuisine, lantern, parade, fireworks, monument, handicraft, souvenir.'),
                        C::node('e03-b1-3', 'الضيافة والآداب (Hospitality & Etiquette)', 'hospitality, respect, greeting, bow, shake hands, etiquette.'),
                    ]
                ),
                C::node(
                    'e03-b2',
                    'المترادفات والمتضادات (Synonyms & Antonyms)',
                    'أهم أزواج الكلمات المترادفة والمتضادة المقررة في امتحانات الشهادة الإعدادية.',
                    [
                        C::node('e03-b2-1', 'Traditional × Modern / Local × International', 'traditional (= customary) × modern؛ و local (= native) × international (= global).'),
                        C::node('e03-b2-2', 'Preserve × Destroy / Polite × Rude', 'preserve (= protect/keep) × destroy (= damage)؛ و polite (= respectful) × rude (= impolite).'),
                        C::node('e03-b2-3', 'Similar × Different / Famous × Unknown', 'similar (= alike) × different (= diverse)؛ و famous (= well-known) × unknown (= obscure).'),
                    ]
                ),
                C::node(
                    'e03-b3',
                    'البادئات واللاحقات (Prefixes & Suffixes)',
                    'تشكيل الصفات والأسماء والمتضادات باستخدام البادئات واللاحقات الأساسية.',
                    [
                        C::node('e03-b3-1', 'لاحقات الصفات (-al / -ful / -less)', 'cultural, traditional (-al)؛ respectful, colourful (-ful)؛ careless, endless (-less).'),
                        C::node('e03-b3-2', 'لاحقات الأسماء (-tion / -ity)', 'celebration, preservation (-tion)؛ diversity, hospitality, nationality (-ity).'),
                        C::node('e03-b3-3', 'البادئات (multi- / inter- / un- / dis-)', 'multicultural (متعدد)، international (دولي)، unknown (عكس الصفة)، disrespect (عكس الفعل/الاسم).'),
                    ]
                ),
                C::node(
                    'e03-b4',
                    'الفروق اللغوية الهامة (Language Notes)',
                    'التمييز الدقيق بين الكلمات المتشابهة في الشكل أو المعنى.',
                    [
                        C::node('e03-b4-1', 'Custom / Habit / Tradition & Costume', 'habit عادة فردية، custom عادة مجتمعية، tradition تقليد موروث، أما costume فمعناها زي تقليدي.'),
                        C::node('e03-b4-2', 'Wear / Dress / Put on & Festival / Feast', 'wear حالة لبس، put on فعل اللبس، dress (+ شخص / up / in)؛ و festival مهرجان × feast عيد ديني/وليمة.'),
                        C::node('e03-b4-3', 'Take place / Take part in & Proud of / to', 'take place يحدث (معلوم فقط)، take part in يشارك في؛ proud of + اسم/V-ing × proud to + مصدر.'),
                    ]
                ),
                C::node(
                    'e03-b5',
                    'نصوص القراءة والكتابة (Reading & Writing)',
                    'مقارنة التقاليد المصرية والعالمية وإتقان المحادثة والفقرة الإنشائية.',
                    [
                        C::node('e03-b5-1', 'التراث المصري (Sham El-Nessim & Nubia)', 'شم النسيم (تلوين البيض والحدائق) والتراث النوبي (البيوت الملونة والفلكلور والحرف اليدوية وكرم الضيافة).'),
                        C::node('e03-b5-2', 'ثقافات العالم (Japan & Chinese New Year)', 'طقوس الشاي والانحناء في اليابان، والفوانيس الحمراء والمواكب والألعاب النارية في السنة الصينية الجديدة.'),
                        C::node('e03-b5-3', 'المحادثة والفقرة (Dialogue & Paragraph)', 'استخدام المضارع البسيط لوصف التقاليد، وكتابة فقرة مترابطة من 110 كلمة عن Egyptian Traditions and Culture.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e03-q01',
                1,
                'The valuable buildings, traditions, and art passed from past generations to us are called our cultural _______.',
                [
                    'etiquette',
                    'heritage',
                    'fireworks',
                    'souvenir',
                ],
                1,
                'كلمة heritage تعني «التراث» الذي يشمل المباني الأثرية والتقاليد والفنون الموروثة من الأجيال السابقة، بينما etiquette آداب السلوك، وfireworks الألعاب النارية، وsouvenir هدية تذكارية.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q02',
                2,
                'Egyptians are famous around the world for their warm _______; they always welcome guests kindly.',
                [
                    'parade',
                    'cuisine',
                    'hospitality',
                    'diversity',
                ],
                2,
                'كلمة hospitality تعني «كرم الضيافة وحسن استقبال الضيوف»، وهي تناسب سياق الترحيب بالضيوف بلطف.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q03',
                3,
                'In Japan, people usually _______ politely instead of hugging when they greet someone formally.',
                [
                    'bow',
                    'preserve',
                    'celebrate',
                    'destroy',
                ],
                0,
                'الفعل bow يعني «ينحني تحيةً»، وهو أسلوب التحية الرسمي التقليدي الشهير في الثقافة اليابانية.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q04',
                4,
                'Traditional songs, dances, and stories of a specific community are known as its _______.',
                [
                    'lanterns',
                    'monuments',
                    'ancestors',
                    'folklore',
                ],
                3,
                'كلمة folklore تعني «التراث الشعبي / الفلكلور» الذي يضم الأغاني والرقصات والحكايات الشعبية الخاصة بمجتمع ما.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q05',
                5,
                'My grandmother _______ her favourite recipes down to my mother, who now teaches them to me.',
                [
                    'took',
                    'shook',
                    'passed',
                    'dressed',
                ],
                2,
                'الفعل الاصطلاحي pass down يعني «يورّث / ينقل عبر الأجيال» (passed ... down)، وهو التعبير المقرر لوصف انتقال التقاليد من جيل لآخر.',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q06',
                6,
                'During the festival, the folk dancers wore colourful traditional _______ made in Nubia.',
                [
                    'costumes',
                    'customs',
                    'habits',
                    'greetings',
                ],
                0,
                'كلمة costumes تعني «أزياء تقليدية أو تنكرية» (تُلبس مع الفعل wore)، أما customs فمعناها «عادات اجتماعية» — وهذا من أشهر فخاخ الامتحان.',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q07',
                7,
                'The antonym (opposite) of the word "preserve" is _______.',
                [
                    'protect',
                    'destroy',
                    'maintain',
                    'respect',
                ],
                1,
                'كلمة preserve تعني «يحافظ على / يصون»، وعكسها destroy (يدمر)، بينما protect وmaintain مرادفان لها.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q08',
                8,
                'To turn the noun "tradition" into an adjective, we add the suffix _______.',
                [
                    '-ity',
                    '-tion',
                    '-less',
                    '-al',
                ],
                3,
                'اللاحقة -al تحول الاسم tradition إلى الصفة traditional (تقليدي)، مثل culture ← cultural.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q09',
                9,
                'Sham El-Nessim _______ every year in spring, and families spend the day in parks.',
                [
                    'takes place',
                    'takes part in',
                    'is taken place',
                    'shakes hands',
                ],
                0,
                'التعبير take place يعني «يحدث / يُقام» وهو فعل لازم لا يُبنى للمجهول أبدًا (لذلك is taken place خطأ)، أما take part in فمعناها «يشارك في».',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q10',
                10,
                'More than two hundred students _______ the school cultural exhibition last week.',
                [
                    'took place',
                    'passed down',
                    'took part in',
                    'put on',
                ],
                2,
                'التعبير take part in (= participate in) يعني «يشارك في»، وقد جاء في الماضي took part in لوجود last week.',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q11',
                11,
                'The prefix "multi-" in the word "multicultural" means _______.',
                [
                    'between',
                    'not',
                    'without',
                    'many',
                ],
                3,
                'البادئة multi- تعني «متعدد / كثير» (many)، فكلمة multicultural تعني «متعدد الثقافات»، بينما inter- تعني بين، وun- تعني لا/عكس، و-less تعني بدون.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q12',
                12,
                'Waking up at 6 a.m. to jog every day is a healthy personal _______.',
                [
                    'costume',
                    'habit',
                    'ceremony',
                    'monument',
                ],
                1,
                'نستخدم habit للحديث عن «عادة شخصية فردية» يمارسها الشخص يوميًا، بخلاف custom التي تُطلق على عادة مجتمعية عامة.',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q13',
                13,
                'We are all proud _______ our ancient monuments and rich Egyptian identity.',
                [
                    'to',
                    'at',
                    'with',
                    'of',
                ],
                3,
                'الصفة proud يتبعها حرف الجر of عندما يأتي بعدها اسم أو ضمير أو V-ing (proud of our ancient monuments)، بينما يتبعها to + مصدر.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q14',
                14,
                'Hana is proud _______ represent her school in the international cultural competition.',
                [
                    'to',
                    'of',
                    'in',
                    'for',
                ],
                0,
                'لأن ما بعد الفراغ فعل في المصدر (represent)، نستخدم التركيب proud to + inf. بمعنى «فخورة أن تمثل مدرستها».',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q15',
                15,
                'Tourists in Aswan love buying handmade baskets and pottery as local _______.',
                [
                    'etiquettes',
                    'handicrafts',
                    'fireworks',
                    'greetings',
                ],
                1,
                'كلمة handicrafts تعني «الحرف اليدوية» مثل السلال المنسوجة والفخار، وهي من أبرز معالم التراث النوبي في أسوان.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q16',
                16,
                'Which word is the exact synonym of "polite"?',
                [
                    'rude',
                    'unknown',
                    'respectful',
                    'careless',
                ],
                2,
                'كلمة respectful (مهذب/محترم) مرادفة لكلمة polite، أما rude فمضادها، وunknown وcareless بمعانٍ مختلفة تمامًا.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q17',
                17,
                'The street was brightly decorated with red _______ during the Chinese New Year parade.',
                [
                    'lanterns',
                    'ancestors',
                    'habits',
                    'cuisines',
                ],
                0,
                'تُعد الفوانيس الحمراء (red lanterns) الرمز الأشهر في تزيين الشوارع خلال احتفالات السنة الصينية الجديدة لجلب الحظ السعيد.',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q18',
                18,
                'It is cold outside, so please _______ your warm coat before we watch the parade.',
                [
                    'dress',
                    'pass down',
                    'bow',
                    'put on',
                ],
                3,
                'الفعل الاصطلاحي put on يعني «يرتدي (فعل اللبس اللحظي)» ويأتي بعده اسم الملابس مباشرة، أما dress فلا يأتي بعدها اسم الملابس مباشرة.',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q19',
                19,
                'Adding the prefix "inter-" to "national" creates "international", which is the antonym of _______.',
                [
                    'global',
                    'local',
                    'foreign',
                    'diverse',
                ],
                1,
                'كلمة international تعني «دولي / عالمي»، ومضادها هو local (محلي)، بينما global وforeign قريبتان من معناها.',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q20',
                20,
                'The _______ of the Japanese tea ceremony teaches guests patience, calmness, and deep respect.',
                [
                    'souvenir',
                    'monument',
                    'etiquette',
                    'firework',
                ],
                2,
                'كلمة etiquette تعني «آداب السلوك والبروتوكول المتبع»، وتصف القواعد الدقيقة التي يتعلمها الضيوف في طقوس الشاي اليابانية.',
                'hard'
            ),
            C::mcq(
                'p3en-e03-q21',
                21,
                'We can form the noun from the adjective "diverse" by adding the suffix _______.',
                [
                    '-al',
                    '-ful',
                    '-less',
                    '-ity',
                ],
                3,
                'بإضافة اللاحقة -ity إلى الصفة diverse (متنوع) نحصل على الاسم diversity (التنوع)، كما في hospitable ← hospitality.',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q22',
                22,
                'Our ancient _______ left behind amazing temples and traditions that still inspire us today.',
                [
                    'souvenirs',
                    'ancestors',
                    'festivals',
                    'parades',
                ],
                1,
                'كلمة ancestors تعني «الأجداد / الأسلاف القدماء»، وهي الكلمة المناسبة لوصف من تركوا لنا المعابد والتقاليد العريقة.',
                'easy'
            ),
            C::mcq(
                'p3en-e03-q23',
                23,
                'At the end of the museum tour, Nadia bought a small papyrus bookmark as a _______ of her visit.',
                [
                    'souvenir',
                    'ceremony',
                    'diversity',
                    'generation',
                ],
                0,
                'كلمة souvenir تعني «هدية تذكارية» يشتريها الزائر ليتذكر بها رحلته أو المكان الذي زاره.',
                'medium'
            ),
            C::mcq(
                'p3en-e03-q24',
                24,
                'To give the opposite meaning of the verb "respect", we add the prefix _______.',
                [
                    'multi-',
                    'inter-',
                    'dis-',
                    're-',
                ],
                2,
                'البادئة dis- تعطي عكس الفعل أو الاسم respect لتصبح disrespect (عدم احترام / لا يحترم).',
                'hard'
            ),
            C::tf(
                'p3en-e03-q25',
                25,
                'The words "traditional" and "modern" are antonyms (opposites in meaning).',
                true,
                'عبارة صحيحة؛ لأن كلمة traditional تعني «تقليدي/موروث»، ومضادها modern بمعنى «حديث/عصري».',
                'easy'
            ),
            C::tf(
                'p3en-e03-q26',
                26,
                'In English, it is grammatically correct to say: "The spring festival is taken place every April."',
                false,
                'عبارة خاطئة؛ لأن الفعل الاصطلاحي take place فعل لازم لا يأخذ مفعولاً ولا يُبنى للمجهول أبدًا، والصحيح: "The spring festival takes place every April."',
                'medium'
            ),
            C::tf(
                'p3en-e03-q27',
                27,
                'Sham El-Nessim is an ancient Egyptian spring festival where families colour eggs and enjoy outdoor picnics.',
                true,
                'عبارة صحيحة؛ فشم النسيم عيد ربيعي مصري عريق يعود للفراعنة، ومن أبرز تقاليده تلوين البيض والخروج للحدائق وتناول الأسماك المملحة.',
                'easy'
            ),
            C::tf(
                'p3en-e03-q28',
                28,
                'The words "custom" and "costume" have the exact same meaning and can be used interchangeably.',
                false,
                'عبارة خاطئة؛ فكلمة custom تعني «عادة اجتماعية»، بينما كلمة costume تعني «زي تقليدي أو تنكري»، ولا يمكن استخدام إحداهما مكان الأخرى.',
                'medium'
            ),
            C::tf(
                'p3en-e03-q29',
                29,
                'After "proud of", we must always use the bare infinitive verb without "-ing".',
                false,
                'عبارة خاطئة؛ فبعد حرف الجر of في التركيب proud of نستخدم اسمًا أو ضميرًا أو فعلًا ينتهي بـ V-ing، أما الفعل في المصدر فيأتي بعد proud to.',
                'hard'
            ),
            C::tf(
                'p3en-e03-q30',
                30,
                'Adding the suffix "-less" to a noun like "care" creates an adjective meaning "without care" (careless).',
                true,
                'عبارة صحيحة؛ فاللاحقة -less تكوّن صفة تفيد النفي أو الخلو من الشيء (without)، مثل careless (مهمل/بلا حرص) وendless (لا ينتهي).',
                'easy'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e03',
            'moe-p3-t2-en-e03',
            'Unit 8: مفردات ونصوص الثقافات والتقاليد (Cultures Vocabulary & Reading)',
            'المفردات والقراءة',
            self::UNIT_TITLE,
            '7f2PUJkU6I0',
            56,
            'More English - Mai Magedy',
            $contentAr,
            $mindmap,
            $questions
        );
    }

    /**
     * Lesson p3-t2-en-e04: Unit 8 Relative Clauses Grammar
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson04RelativeClausesGrammar(): array
    {
        $contentAr = <<<'MD'
## أولاً: مدخل إلى جمل وضمائر الوصل (Relative Clauses & Relative Pronouns)
تُستخدم **جملة الوصل (`Relative Clause`)** لربط جملتين ووصف اسم يسبقها مباشرة يُسمى **الاسم السابق (`Antecedent`)** دون الحاجة لتكراره. ويؤدي **ضمير الوصل (`Relative Pronoun`)** دور «الجسر» الذي يربط بين الاسم والجملة الواصفة له.

### الجدول المرجعي الشامل لضمائر الوصل
| ضمير الوصل | الاستخدام الأساسي | مثال واضح (Example) | ملاحظة ذهبية للامتحان |
|---|---|---|---|
| **`who`** | للعاقل (فاعل أو مفعول) | The guide **who** showed us Aswan was Nubian. | لا تأتي بعد حرف جر مباشرة |
| **`whom`** | للعاقل (مفعول رسمي — خاصة بعد حرف الجر) | The friend with **whom** I travelled is kind. | واجبة بعد حرف الجر للعاقل |
| **`which`** | لغير العاقل (أشياء وحيوانات) وللجملة الكاملة | The lantern **which** I bought is red. | تقبل حرف الجر قبلها وتأتي بعد الفاصلة |
| **`that`** | للعاقل وغير العاقل (في الجمل المحددة فقط) | The dish **that** we ate was delicious. | **ممنوعة بعد الفاصلة (`,`) وبعد حرف الجر!** |
| **`whose`** | للملكية (عاقل وغير عاقل) | The artist **whose** paintings won is famous. | **يتبعها دائمًا اسم مملوك بدون `a/an/the`!** |
| **`where`** | للمكان (= `in / at / on + which`) | Aswan is the city **where** I was born. | **ممنوع وجود حرف جر للمكان في الجملة!** |
| **`when`** | للزمان (= `in / on / at + which`) | Spring is the season **when** flowers bloom. | **ممنوع وجود حرف جر للزمان في الجملة!** |
| **`what`** | بمعنى «ما / الشيء الذي» (= `the thing(s) that`) | I didn't hear **what** he said. | **لا يسبقها أبدًا اسم موصول (`antecedent`)!** |

---

## ثانياً: ضمائر الأشخاص والأشياء والملكية (`who / whom / which / that / whose`)

### 1. `who` و `that` للأشخاص (العاقل)
- **في حالة الفاعل** *(يتبع الضمير فعل مباشرة)*:
  - *Example:* The teacher **who / that** teaches us history loves Egyptian heritage.
- **في حالة المفعول** *(يتبع الضمير فاعل + فعل)*:
  - *Example:* The tourist **who / that** we helped yesterday thanked us warmly.

### 2. `whom` للمفعول العاقل (الأسلوب الرسمي وبعد حروف الجر)
- تحل `whom` محل المفعول العاقل فقط (ولا تحل أبدًا محل الفاعل!).
- **أهم موضع امتحاني لها**: إذا جاء **حرف جر قبل ضمير الوصل العاقل مباشرة**، نستخدم **`whom` فقط** (يُمنع استخدام `who` أو `that`):
  - ✅ *Example:* The friend **with whom** I visited Luxor is Japanese.
  - ✅ *Example:* The manager **to whom** I spoke was very polite.
  - ❌ *خطأ شائع:* The friend with **who** / with **that** I visited Luxor...

### 3. `which` و `that` للأشياء والحيوانات (غير العاقل)
- **فاعل غير عاقل**: *The festival **which / that** takes place in April is Sham El-Nessim.*
- **مفعول غير عاقل**: *The souvenir **which / that** she chose was handmade.*
- **بعد حرف الجر لغير العاقل**: نستخدم **`which` فقط** (ولا نستخدم `that`):
  - ✅ *Example:* The house **in which** my grandfather grew up is in Nubia.
- **استخدام خاص لـ `, which` للإشارة إلى الجملة السابقة كلها (Whole Clause)**:
  - عندما نعلّق على الحدث الكامل في الجملة الأولى، نضع فاصلة ثم **`which` فقط** (ولا يصح `that` ولا `what`):
  - ✅ *Example:* He arrived late for the ceremony**, which** annoyed the host.
  - ✅ *Example:* She forgot her passport**, which** meant she missed the flight.

### 4. `whose` للملكية (للعاقل وغير العاقل)
- تحل `whose` محل صفات الملكية (`my / his / her / its / their / our`) أو `'s` الملكية، **ويجب دائمًا أن يتبعها اسم مملوك مباشرة**:
  - **للعاقل**: *I met a writer **whose** books describe ancient customs.* *(أصلها: his books)*
  - **لغير العاقل**: *We visited a temple **whose** walls are decorated with paintings.* *(أصلها: its walls)*
- **تحذير مهم**: انتبه للكلمات التي تصلح أن تكون **اسمًا وفعلاً** في الوقت نفسه (مثل `work / play / watch / stay / visit / love`):
  - *The man **whose** **work** is respected...* ← هنا `work` **اسم** (عمله) ← نستخدم **`whose`**.
  - *The man **who** **works** in the museum...* ← هنا `works` **فعل** (يعمل) ← نستخدم **`who`**.

---

## ثالثاً: ضمائر المكان والزمان وما يعادل «الشيء الذي» (`where / when / what`)

### 1. قاعدة المكان: الفرق الذهبي بين `where` و `which`
أكثر سؤال يتكرر في امتحانات الشهادة الإعدادية هو اختيار `where` مقابل `which` بعد اسم مكان (`city / village / school / museum / house / park`). طبّق هذا الجدول دائمًا:

| الحالة | المثال الصحيح | الضمير | السبب |
|---|---|---|---|
| **1. حدوث الفعل داخل/في المكان (بدون حرف جر)** | This is the village **where** my ancestors lived. | **`where`** | المعنى: عاشوا **في** القرية، ولا يوجد حرف جر `in` |
| **2. وجود حرف جر في آخر الجملة** | This is the village **which / that** my ancestors lived **in**. | **`which / that`** | وجود `in` في النهاية يمنع استخدام `where` |
| **3. وجود حرف جر قبل الفراغ مباشرة** | This is the village **in which** my ancestors lived. | **`which`** | بعد حرف الجر نضع `which` فقط (لا `where` ولا `that`) |
| **4. وصف المكان كشيء أو كمفعول مباشر لفعل متعدٍ** | This is the village **which / that** we **visited / built / love**. | **`which / that`** | الفعل `visit` يأخذ القرية مفعولاً مباشرًا بلا حرف جر |
| **5. المكان فاعل (بعد الفراغ فعل مباشرة)** | Cairo is a city **which / that** **has** great monuments. | **`which / that`** | `where` لا يأتي بعدها فعل مباشرة أبدًا! |

### 2. قاعدة الزمان: الفرق بين `when` و `which`
- نستخدم **`when`** (= `in / on / at + which`) عندما يقع الحدث **في ذلك الوقت**، دون وجود حرف جر للزمان:
  - *Example:* Ramadan is the month **when** families gather for Iftar. (= *in which families gather*)
- نستخدم **`which / that`** مع اسم الزمان في ثلاث حالات:
  1. وجود حرف جر للزمان: *Friday is the day **on which** we meet.* / *Friday is the day **which** we meet **on**.*
  2. الزمان مفعول مباشر لفعل متعدٍ: *I will never forget the day **which / that** we **spent** in Aswan.*
  3. الزمان فاعل للجملة (بعده فعل مباشرة): *2026 is a year **which / that** **brought** great success.*

### 3. استخدام `what` (= `the thing(s) that`)
- تأتي `what` بمعنى «ما / الشيء الذي»، و**ممنوع تمامًا أن يسبقها اسم موصول**! تأتي في أول الجملة أو بعد فعل أو حرف جر:
  - ✅ *Example:* **What** makes Egyptian culture special is its hospitality.
  - ✅ *Example:* Tell me **what** happened at the festival.
  - ❌ *خطأ شائع:* The tradition **what** I like most is... ← ✅ الصحيح: The tradition **which / that** I like most is...
  - **ملاحظة**: بعد كلمات مثل `all / everything / something / anything / nothing / the only` نستخدم **`that`** وليس `what`: *Everything **that** she cooked was tasty.*

---

## رابعاً: جمل الوصل المحدِّدة وغير المحدِّدة (Defining vs Non-defining Clauses)

| وجه المقارنة | جملة وصل محدِّدة (`Defining`) | جملة وصل غير محدِّدة (`Non-defining`) |
|---|---|---|
| **الوظيفة** | تعطي معلومة **أساسية** لتحديد الاسم (لا يمكن حذفها) | تعطي معلومة **إضافية** عن اسم معروف مسبقًا (يمكن حذفها) |
| **الفواصل (`,`)** | **لا توجد فواصل** | **تُحاط بفاصلتين** `, ... ,` (أو فاصلة واحدة في نهاية الجملة) |
| **استخدام `that`** | **مسموح** بدلاً من `who / which` | **ممنوع منعًا باتًا!** نستخدم `who / which / whose / where / when` فقط |
| **حذف ضمير الوصل** | **مسموح** إذا كان الضمير مفعولاً | **ممنوع نهائيًا** حتى لو كان الضمير مفعولاً |
| **مثال تطبيقي** | The museum **which / that** I visited is huge. | The Grand Egyptian Museum**, which** opened in Giza**,** is huge. |

> **قاعدة ذهبية**: إذا وجدت **فاصلة (`,`)** قبل الفراغ مباشرة، اشطب فورًا الخيار **`that`** من تفكيرك!

---

## خامساً: حذف ضمير الوصل وجمل الوصل المختصرة (Omission & Reduced Clauses)

### 1. متى يمكن حذف ضمير الوصل (`who / which / that / whom`)؟
- يُحذف الضمير **فقط** عندما يكون **مفعولاً** في جملة وصل **محدِّدة (بدون فواصل)** — وعلامته أن يتبعه **`فاعل + فعل`**:
  - *Full:* The lantern **(which / that)** **I bought** is colourful. → *Omitted:* The lantern **I bought** is colourful. ✅
  - *Full:* The guest **(who / whom / that)** **we welcomed** is from Japan. → *Omitted:* The guest **we welcomed** is from Japan. ✅
- **متى يُمنع الحذف تمامًا؟**
  1. إذا كان الضمير **فاعلاً** (يتبعه فعل مباشرة): *The girl **who** won the prize is my sister.* (❌ لا يُحذف `who`).
  2. في الجمل **غير المحدِّدة** (مع الفواصل): *My uncle, **who** you met, lives in Luxor.* (❌ لا يُحذف).
  3. مع ضمير الملكية **`whose`**: *The boy **whose** bag was lost cried.* (❌ لا يُحذف).
  4. بعد حرف جر مباشرة: *The pen **with which** I wrote.* (❌ لا يُحذف).

### 2. جمل الوصل المختصرة (`Reduced Relative Clauses`)
يمكن اختصار جملة الوصل التي يكون فيها الضمير **فاعلاً** بإحدى طريقتين:
- **أولاً: المبني للمعلوم (`Active`) ← نحذف الضمير و(الفعل المساعد إن وُجد) ونضع `V-ing`**:
  - *The boy **who is standing** near the stage is my cousin.* → *The boy **standing** near the stage is my cousin.*
  - *People **who live** in Nubia are famous for hospitality.* → *People **living** in Nubia are famous for hospitality.*
- **ثانياً: المبني للمجهول (`Passive`) ← نحذف الضمير وفعل `be` ونضع التصريف الثالث `p.p.`**:
  - *The dish **which is made** in Egypt is called koshary.* → *The dish **made** in Egypt is called koshary.*
  - *The lanterns **which were hung** across the street glowed brightly.* → *The lanterns **hung** across the street glowed brightly.*

---

## سادساً: أخطر فخاخ الشهادة الإعدادية وتدريبات محلولة (Exam Traps & Practice)

### أخطر 4 فخاخ قاتلة في الامتحان
1. **فخ تكرار الضمير (`No Redundant Pronoun`)**: ضمير الوصل يحل محل الضمير العائد، لذا **يُمنع وجود ضمير مفعول أو ظرف مكرر داخل جملة الوصل**:
   - ❌ *The man who I met **him** yesterday is a guide.* → ✅ *The man who I met yesterday is a guide.*
   - ❌ *The book which I read **it** was exciting.* → ✅ *The book which I read was exciting.*
   - ❌ *The park where we celebrated **there** was crowded.* → ✅ *The park where we celebrated was crowded.*
2. **فخ `whose` مقابل `who's`**:
   - **`whose`** = للملكية + **اسم** (*The girl **whose** mother is a doctor...*)
   - **`who's`** = اختصار **`who is`** أو **`who has`** (*The girl **who's** wearing a red scarf...* / *The boy **who's** won the medal...*)
3. **فخ `where` مع وجود حرف جر أو فعل مباشر**:
   - تذكّر: `where` = `in/at/on + which`. إذا وجدت `in/at/on` أو وجدت فعلاً بعد الفراغ مباشرة، فاختر **`which`**!
4. **فخ `that` بعد الفاصلة أو حرف الجر**:
   - ❌ *Luxor, **that** is full of monuments...* → ✅ *Luxor, **which** is full of monuments...*
   - ❌ *The city in **that** I live...* → ✅ *The city in **which** I live...*

### تدريبات محلولة بنمط تصحيح الخطأ (Complete with the Correct Form)
1. *Aswan is the city **(which)** my grandparents live.* → الحل: **`where`** (لوقوع الحدث داخل المكان دون حرف جر).
2. *Aswan is the city **(where)** we visited last winter.* → الحل: **`which` / `that`** (الفعل `visited` متعدٍّ يأخذ المدينة مفعولاً مباشرًا).
3. *My aunt, **(that)** lives in Alexandria, makes great sweets.* → الحل: **`who`** (توجد فاصلة قبل الفراغ، فيُمنع استخدام `that`).
4. *That is the student **(who's)** project won first prize.* → الحل: **`whose`** (يتبع الفراغ اسم مملوك `project` بمعنى «الذي مشروعه»).
5. *The handicrafts **(making)** in Nubia are sold worldwide.* → الحل: **`made`** (جملة وصل مختصرة مبنية للمجهول: `which are made → made`).
6. *The person to **(who)** you sent the email has already replied.* → الحل: **`whom`** (بعد حرف الجر `to` للعاقل نستخدم `whom` فقط).
MD;

        $mindmap = C::node(
            'e04-root',
            'Unit 8: Relative Clauses — ضمائر وجمل الوصل',
            'خريطة متكاملة لقواعد ضمائر الوصل والجمل المحددة وغير المحددة والحذف والاختصار وفخاخ الامتحانات.',
            [
                C::node(
                    'e04-b1',
                    'العاقل وغير العاقل والملكية (People, Things & Possession)',
                    'الضمائر الأساسية لربط الأشخاص والأشياء والملكية.',
                    [
                        C::node('e04-b1-1', 'who / that / whom (للعاقل)', 'who/that للفاعل والمفعول، بينما whom للمفعول الرسمي وواجبة بعد حرف الجر (with whom).'),
                        C::node('e04-b1-2', 'which / that (لغير العاقل)', 'للأشياء والحيوانات؛ وتُستخدم (, which) بعد فاصلة للإشارة للجملة السابقة كلها.'),
                        C::node('e04-b1-3', 'whose + noun (للملكية)', 'تحل محل his/her/its/their/\'s للعاقل وغير العاقل ويتبعها دائمًا اسم مملوك مباشرة.'),
                    ]
                ),
                C::node(
                    'e04-b2',
                    'المكان والزمان و what (Place, Time & What)',
                    'ضمائر الظروف والتمييز الدقيق بينها وبين which.',
                    [
                        C::node('e04-b2-1', 'where vs which (فخ المكان)', 'where عند وقوع الحدث في المكان بلا حرف جر؛ أما مع حرف جر أو فعل مباشر أو visit فنستخدم which.'),
                        C::node('e04-b2-2', 'when vs which (فخ الزمان)', 'when عند وقوع الحدث في ذلك الوقت بلا حرف جر؛ وwhich إذا كان الزمن فاعلاً أو مفعولاً مباشرًا أو مع حرف جر.'),
                        C::node('e04-b2-3', 'what (= the thing that)', 'لا يسبقها اسم موصول أبدًا؛ وبعد all / everything نستخدم that وليس what.'),
                    ]
                ),
                C::node(
                    'e04-b3',
                    'المحددة وغير المحددة (Defining vs Non-defining)',
                    'قواعد الفواصل ومنع that بعد الفاصلة وحروف الجر.',
                    [
                        C::node('e04-b3-1', 'Defining Clauses (محددة)', 'معلومة أساسية بدون فواصل؛ تسمح بـ that وبحذف ضمير المفعول.'),
                        C::node('e04-b3-2', 'Non-defining Clauses (غير محددة)', 'معلومة إضافية بين فاصلتين (, ... ,)؛ يُمنع فيها that ويُمنع حذف الضمير.'),
                        C::node('e04-b3-3', 'بعد حروف الجر (Prepositions)', 'نستخدم prep. + whom للعاقل و prep. + which لغير العاقل فقط؛ ممنوع that و who و where.'),
                    ]
                ),
                C::node(
                    'e04-b4',
                    'الحذف والاختصار (Omission & Reduction)',
                    'متى نحذف ضمير الوصل وكيف نختصر جملة الوصل.',
                    [
                        C::node('e04-b4-1', 'حذف ضمير الوصل المفعول', 'يُحذف who/which/that في الجملة المحددة فقط إذا تبعه (فاعل + فعل)، ولا يُحذف الفاعل أو whose.'),
                        C::node('e04-b4-2', 'الاختصار بالمعلوم (V-ing)', 'نحذف ضمير الفاعل والفعل المساعد ونستخدم V-ing: the boy standing there.'),
                        C::node('e04-b4-3', 'الاختصار بالمجهول (p.p.)', 'نحذف ضمير الفاعل وفعل be ونستخدم التصريف الثالث: the dish made in Egypt.'),
                    ]
                ),
                C::node(
                    'e04-b5',
                    'فخاخ الشهادة الإعدادية (Exam Traps)',
                    'أكثر الأخطاء شيوعًا وكيفية تفاديها في سؤال الاختياري وتصحيح الخطأ.',
                    [
                        C::node('e04-b5-1', 'منع تكرار الضمير (No Redundant Pronoun)', 'لا نضع him / it / there داخل جملة الوصل بعد who / which / where.'),
                        C::node('e04-b5-2', 'التمييز بين whose و who\'s', 'whose + اسم للملكية، بينما who\'s اختصار who is أو who has.'),
                        C::node('e04-b5-3', 'مراجعة حروف الجر والفواصل', 'ابحث فورًا عن فاصلة (,) أو حرف جر (in/at/on/with/to) قبل اختيار ضمير الوصل.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e04-q01',
                1,
                'Aswan is the beautiful city _______ my grandparents lived for fifty years.',
                [
                    'which',
                    'whose',
                    'where',
                    'whom',
                ],
                2,
                'نستخدم where للمكان لأن الفعل lived وقع «في» المدينة ولا يوجد حرف جر (in) داخل جملة الوصل.',
                'easy'
            ),
            C::mcq(
                'p3en-e04-q02',
                2,
                'Aswan is the beautiful city _______ we visited during the mid-year holiday.',
                [
                    'which',
                    'where',
                    'when',
                    'whose',
                ],
                0,
                'رغم أن Aswan مكان، فإن الفعل visited فعل متعدٍ يأخذ المدينة مفعولاً مباشرًا (نقول visited the city بلا حرف جر)، لذا نستخدم which وليس where.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q03',
                3,
                'That is the Nubian artist _______ colourful paintings are displayed in the museum.',
                [
                    'who',
                    'whom',
                    'who\'s',
                    'whose',
                ],
                3,
                'نستخدم whose للملكية لأن ما بعدها اسم مملوك (colourful paintings = لوحاته الملونة)، أما who\'s فاختصار who is أو who has ولا تفيد الملكية.',
                'easy'
            ),
            C::mcq(
                'p3en-e04-q04',
                4,
                'The tour guide _______ showed us around the pyramids spoke three languages fluently.',
                [
                    'which',
                    'who',
                    'whose',
                    'whom',
                ],
                1,
                'الاسم السابق عاقل (The tour guide) ويتبع الفراغ فعل مباشرة (showed)، إذن الضمير فاعل عاقل فنستخدم who (ولا تصح whom للفاعل).',
                'easy'
            ),
            C::mcq(
                'p3en-e04-q05',
                5,
                'Luxor, _______ is famous for its ancient temples, attracts tourists from every continent.',
                [
                    'which',
                    'that',
                    'where',
                    'what',
                ],
                0,
                'لوجود فاصلة (جملة غير محددة) يُمنع استخدام that، ولأن بعد الفراغ فعل مباشرة (is famous) لا تصح where؛ إذن الإجابة الصحيحة هي which فقط.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q06',
                6,
                'The friend with _______ I travelled to Alexandria last summer is from Japan.',
                [
                    'who',
                    'that',
                    'whom',
                    'whose',
                ],
                2,
                'بعد حرف الجر مباشرة (with) ومع الاسم العاقل (The friend) نستخدم whom فقط، ويُمنع استخدام who أو that بعد حرف الجر.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q07',
                7,
                'This is the traditional house in _______ our great-grandfather was born.',
                [
                    'where',
                    'that',
                    'what',
                    'which',
                ],
                3,
                'لوجود حرف الجر in قبل الفراغ مباشرة، نستخدم which فقط (in which = where)، ويُمنع استخدام where أو that بعد حرف الجر.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q08',
                8,
                'Spring is the pleasant season _______ Egyptians celebrate Sham El-Nessim.',
                [
                    'where',
                    'when',
                    'whose',
                    'whom',
                ],
                1,
                'الاسم السابق زمان (the pleasant season) والحدث (celebrate) يقع «في» هذا الفصل دون حرف جر، لذا نستخدم when.',
                'easy'
            ),
            C::mcq(
                'p3en-e04-q09',
                9,
                'Friday is the day _______ I love most because my whole family gathers for lunch.',
                [
                    'when',
                    'where',
                    'which',
                    'whose',
                ],
                2,
                'انتبه لفخ الزمان: الفعل love متعدٍ يأخذ اليوم مفعولاً مباشرًا (I love this day بلا حرف جر)، لذا نستخدم which أو that وليس when.',
                'hard'
            ),
            C::mcq(
                'p3en-e04-q10',
                10,
                'I couldn\'t hear _______ the Japanese host said because the fireworks were loud.',
                [
                    'what',
                    'which',
                    'that',
                    'who',
                ],
                0,
                'نستخدم what (= the thing that) لأنه لا يوجد اسم سابق (antecedent) قبل الفراغ؛ بل سبقه الفعل hear مباشرة.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q11',
                11,
                'He forgot to take off his shoes at the Japanese home, _______ made him feel embarrassed.',
                [
                    'that',
                    'which',
                    'what',
                    'where',
                ],
                1,
                'للإشارة إلى الجملة السابقة بأكملها بعد الفاصلة (نسيانه خلع حذائه) نستخدم `, which` فقط، ولا يصح استخدام that أو what.',
                'hard'
            ),
            C::mcq(
                'p3en-e04-q12',
                12,
                'We visited an ancient monument _______ walls were carved over three thousand years ago.',
                [
                    'which',
                    'where',
                    'that',
                    'whose',
                ],
                3,
                'تُستخدم whose للملكية مع غير العاقل أيضًا (its walls → whose walls = جدرانه)، ويتبعها الاسم المملوك walls مباشرة.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q13',
                13,
                'The village _______ my aunt lives in is famous for handmade pottery.',
                [
                    'which',
                    'where',
                    'when',
                    'whose',
                ],
                0,
                'وجود حرف الجر in في نهاية جملة الوصل (lives in) يمنع استخدام where، لذا نستخدم which أو that.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q14',
                14,
                'The traditional dish _______ in Nubia is served to every guest as a sign of hospitality.',
                [
                    'making',
                    'is made',
                    'made',
                    'makes',
                ],
                2,
                'هذه جملة وصل مختصرة مبنية للمجهول (أصلها: which is made in Nubia)، وعند الاختصار نحذف which is ونُبقي التصريف الثالث made فقط.',
                'hard'
            ),
            C::mcq(
                'p3en-e04-q15',
                15,
                'The boy _______ a glowing lantern in the front row is my younger brother.',
                [
                    'carried',
                    'carries',
                    'is carrying',
                    'carrying',
                ],
                3,
                'جملة وصل مختصرة مبنية للمعلوم (أصلها: who is carrying a glowing lantern)، فنحذف who is ونستخدم اسم الفاعل carrying.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q16',
                16,
                'My uncle, _______ works as a historian in Cairo, wrote a book about Egyptian customs.',
                [
                    'that',
                    'who',
                    'whom',
                    'whose',
                ],
                1,
                'هذه جملة غير محددة بين فاصلتين وتصف عاقلاً في موقع الفاعل (قبل الفعل works)، فيُمنع استخدام that وتُستخدم who فقط.',
                'easy'
            ),
            C::mcq(
                'p3en-e04-q17',
                17,
                'Everything _______ the guide told us about the tea ceremony was fascinating.',
                [
                    'what',
                    'who',
                    'that',
                    'whose',
                ],
                2,
                'بعد الكلمات مثل everything / all / nothing / something نستخدم that وليس what.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q18',
                18,
                'Which of the following sentences is grammatically CORRECT?',
                [
                    'The festival which we attended last week was unforgettable.',
                    'The festival which we attended it last week was unforgettable.',
                    'The festival where we attended last week was unforgettable.',
                    'The festival what we attended last week was unforgettable.',
                ],
                0,
                'الجملة الأولى صحيحة تمامًا؛ الثانية خطأ لتكرار الضمير (it)، والثالثة خطأ لأن attend فعل متعدٍ لا يأخذ where، والرابعة خطأ لاستخدام what بعد اسم سابق.',
                'hard'
            ),
            C::mcq(
                'p3en-e04-q19',
                19,
                'In which sentence can the relative pronoun be OMITTED (deleted) correctly?',
                [
                    'The woman who lives next door is from Nubia.',
                    'Cairo, which I love deeply, is a historic city.',
                    'The student whose project won is very proud.',
                    'The souvenir which I bought in Khan El-Khalili was handmade.',
                ],
                3,
                'لا يُحذف ضمير الوصل إلا إذا كان مفعولاً في جملة محددة بدون فواصل (which I bought ← يمكن قول: The souvenir I bought). أما في باقي الجمل فهو فاعل أو بعد فاصلة أو whose فيُمنع حذفه.',
                'hard'
            ),
            C::mcq(
                'p3en-e04-q20',
                20,
                'That is the kind host _______ invited our entire family to the wedding feast.',
                [
                    'whose',
                    'who\'s',
                    'which',
                    'whom',
                ],
                1,
                'الفعل بعد الفراغ تصريف ثالث (invited) ليكوّن المضارع التام (has invited)، لذا نختار who\'s (= who has) وليس whose الخاصة بالملكية.',
                'hard'
            ),
            C::mcq(
                'p3en-e04-q21',
                21,
                '2026 is the year _______ brought many new cultural projects to our city.',
                [
                    'which',
                    'when',
                    'where',
                    'whose',
                ],
                0,
                'رغم أن the year اسم زمان، فإن ما بعد الفراغ فعل مباشرة (brought)، أي أن السنة هي الفاعل، وwhen لا يأتي بعدها فعل مباشرة؛ لذا نستخدم which.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q22',
                22,
                'The museum _______ holds ancient Nubian handicrafts opens at nine o\'clock.',
                [
                    'where',
                    'when',
                    'whom',
                    'that',
                ],
                3,
                'بعد الفراغ فعل مباشرة (holds)، لذا فالمتحف فاعل غير عاقل وليس ظرف مكان؛ ومن ثم نستخدم that أو which ولا تصح where.',
                'easy'
            ),
            C::mcq(
                'p3en-e04-q23',
                23,
                'Monday is the day on _______ the international folklore festival begins.',
                [
                    'when',
                    'which',
                    'that',
                    'where',
                ],
                1,
                'لوجود حرف الجر on قبل الفراغ مباشرة نستخدم which فقط (on which = when)، ويُمنع استخدام when أو that بعد حرف الجر.',
                'medium'
            ),
            C::mcq(
                'p3en-e04-q24',
                24,
                '_______ surprised the foreign visitors most was the warmth of Egyptian hospitality.',
                [
                    'Which',
                    'That',
                    'What',
                    'Who',
                ],
                2,
                'في بداية الجملة وبدون اسم سابق نستخدم What بمعنى «الشيء الذي أدهش الزوار الأجانب أكثر هو دفء الضيافة المصرية».',
                'easy'
            ),
            C::tf(
                'p3en-e04-q25',
                25,
                'In a non-defining relative clause (between commas), we can use "that" instead of "who" or "which".',
                false,
                'عبارة خاطئة؛ يُمنع منعًا باتًا استخدام that في الجمل غير المحددة بعد الفاصلة (`,`)، ونستخدم فقط who أو which أو whose أو where أو when.',
                'easy'
            ),
            C::tf(
                'p3en-e04-q26',
                26,
                'The relative pronoun "whose" must always be followed directly by a noun and can be used for both people and things.',
                true,
                'عبارة صحيحة؛ فضمير الملكية whose يُستخدم للعاقل وغير العاقل معًا ويجب أن يتبعه اسم مملوك مباشرة.',
                'easy'
            ),
            C::tf(
                'p3en-e04-q27',
                27,
                'The sentence "The teacher who I met him at the ceremony was polite" is grammatically correct.',
                false,
                'عبارة خاطئة؛ لأن الضمير him مكرر وزائد (redundant pronoun) ما دام ضمير الوصل who يحل محله، والصحيح حذف him.',
                'medium'
            ),
            C::tf(
                'p3en-e04-q28',
                28,
                'After a preposition like "with" or "to" referring to a person, we must use "whom" rather than "who" or "that".',
                true,
                'عبارة صحيحة؛ فبعد حرف الجر المباشر للعاقل نستخدم whom فقط (مثل: the friend with whom I travelled).',
                'medium'
            ),
            C::tf(
                'p3en-e04-q29',
                29,
                'We can reduce the passive relative clause "the lanterns which were hung in the street" to "the lanterns hung in the street".',
                true,
                'عبارة صحيحة؛ في جملة الوصل المبنية للمجهول نختصرها بحذف ضمير الوصل وفعل be والإبقاء على التصريف الثالث (hung).',
                'hard'
            ),
            C::tf(
                'p3en-e04-q30',
                30,
                'We can always omit (delete) the relative pronoun when it is the SUBJECT of a defining relative clause.',
                false,
                'عبارة خاطئة؛ لا يُحذف ضمير الوصل أبدًا عندما يكون فاعلاً (يتبعه فعل مباشرة)، بل يُحذف فقط عندما يكون مفعولاً في جملة محددة.',
                'medium'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e04',
            'moe-p3-t2-en-e04',
            'Unit 8: قواعد ضمائر الوصل (Relative Clauses)',
            'القواعد اللغوية',
            self::UNIT_TITLE,
            '90pmChIGuYA',
            37,
            'English with Yasmina',
            $contentAr,
            $mindmap,
            $questions
        );
    }
}
