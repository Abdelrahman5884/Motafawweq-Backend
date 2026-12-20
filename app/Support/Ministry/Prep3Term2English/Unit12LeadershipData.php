<?php

namespace App\Support\Ministry\Prep3Term2English;

use App\Support\Ministry\Prep3Term2EnglishCatalog as C;

/**
 * Unit 12 of Egyptian MOE 3rd Preparatory Term 2 English (المنهج الجديد 2026):
 * Unit 12: Leadership and Teamwork — القيادة والعمل الجماعي
 *  - E11: مفردات ونصوص القيادة والعمل الجماعي (Leadership & Teamwork)
 *  - E12: قواعد الكلام المنقول (Reported Statements & Imperatives)
 */
final class Unit12LeadershipData
{
    private const UNIT_TITLE = 'Unit 12: Leadership and Teamwork — القيادة والعمل الجماعي';

    /**
     * @return list<array{lesson: array<string, mixed>, exam: array<string, mixed>}>
     */
    public static function bundles(): array
    {
        return [
            self::lesson11VocabularyAndReading(),
            self::lesson12ReportedSpeechGrammar(),
        ];
    }

    /**
     * Lesson 11: Unit 12 — Vocabulary, Language Notes, Reading, Dialogue & Writing.
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson11VocabularyAndReading(): array
    {
        $contentAr = <<<'MD'
## أولاً: المفردات الأساسية للوحدة (Key Vocabulary — Leadership & Teamwork)
تركّز الوحدة الثانية عشرة على قيم **القيادة الفعّالة (Leadership)** و**العمل الجماعي (Teamwork)** ونماذج **القادة المصريين عبر التاريخ (Egyptian Leaders in History)**. احفظ الكلمات التالية بتصريفاتها واستخداماتها في الجمل الامتحانية:

| Word / Expression | Part of Speech | المعنى بالعربية | مثال تطبيقي |
| --- | --- | --- | --- |
| **leader** | noun | قائد / زعيم | A great **leader** listens carefully to every team member. |
| **leadership** | noun | القيادة (كصفة أو مهارة) | Good **leadership** requires honesty, vision, and patience. |
| **teamwork** | noun (U) | العمل الجماعي | **Teamwork** helps students finish big projects on time. |
| **cooperate** | verb | يتعاون | We must **cooperate** to keep our school clean. |
| **cooperation** | noun | التعاون | Success depends on **cooperation** between teachers and parents. |
| **cooperative** | adjective | متعاون | Salma is very **cooperative** and always helps her classmates. |
| **collaborate** | verb | يتعاون / يتشارك في عمل | Two schools decided to **collaborate** on a science fair. |
| **collaboration** | noun | التعاون المشترك | Their **collaboration** produced an award-winning invention. |
| **motivate** | verb | يحفّز / يشجّع | Coaches **motivate** players before important matches. |
| **motivation** | noun | التحفيز / الدافع | Strong **motivation** keeps you going when tasks get hard. |
| **inspire** | verb | يُلهم | Egyptian scientists **inspire** young people to dream big. |
| **vision** | noun | رؤية مستقبلية / بصيرة | A successful leader has a clear **vision** for the future. |
| **decision** | noun | قرار | Before you **make a decision**, listen to different opinions. |
| **responsibility** | noun | مسؤولية | Taking **responsibility** for mistakes shows maturity. |
| **responsible** | adjective | مسؤول | Every member is **responsible** for completing their part. |
| **respect** | noun / verb | احترام / يحترم | Team members should **respect** each other's ideas. |
| **trust** | noun / verb | ثقة / يثق بـ | **Trust** is the foundation of every strong team. |
| **fairness** | noun | العدل / الإنصاف | Players admire the referee for his **fairness**. |
| **honesty** | noun | الصدق / الأمانة | **Honesty** builds lasting relationships in any community. |
| **communication** | noun | التواصل | Clear **communication** prevents misunderstandings in a group. |
| **confidence** | noun | الثقة بالنفس | Practice gave Omar the **confidence** to speak on stage. |
| **confident** | adjective | واثق من نفسه | She felt **confident** after preparing well for the exam. |
| **initiative** | noun | مبادرة | Nada took the **initiative** to organize a charity book drive. |
| **volunteer** | noun / verb | متطوع / يتطوع | Many students **volunteer** to plant trees in their neighborhood. |
| **role model** | noun | قدوة / مثل أعلى | Dr. Magdi Yacoub is an inspiring **role model** for youth. |
| **achieve / accomplish** | verb | يحقق / يُنجز | Together, we can **achieve / accomplish** impossible goals. |
| **achievement** | noun | إنجاز | Winning the national robotics prize was a huge **achievement**. |
| **organize** | verb | ينظّم | Let's **organize** our tasks before we start working. |
| **delegate** | verb | يفوّض / يوزّع المهام | Wise leaders **delegate** tasks instead of doing everything alone. |
| **support** | verb / noun | يدعم / دعم | Good friends **support** one another during difficult times. |
| **encourage** | verb | يشجّع | Teachers **encourage** students to ask questions freely. |
| **goal / aim** | noun | هدف / غاية | Our main **goal** is to serve our **community** well. |
| **unity** | noun | الوحدة / التكاتف | **Unity** gives a team the strength to overcome any obstacle. |
| **conflict resolution** | noun | حل النزاعات والخلافات | **Conflict resolution** keeps the group focused and peaceful. |
| **compromise** | noun / verb | حل وسط / يتنازل للوصول لحل وسط | Both sides reached a fair **compromise** after a calm discussion. |
| **guide / guidance** | verb / noun | يُرشد / إرشاد وتوجيه | With the teacher's **guidance**, the team solved the problem. |
| **community** | noun | مجتمع محلي | Youth volunteers make a real difference in their **community**. |

---

## ثانيًا: المترادفات والمتضادات (Synonyms & Antonyms)
أسئلة المترادف (`synonym` / `similar in meaning`) والمضاد (`antonym` / `opposite`) ثابتة في امتحان الشهادة الإعدادية. راجع هذا الجدول بعناية:

| الكلمة (Word) | المعنى | المرادف (Synonym) | المضاد (Antonym) |
| --- | --- | --- | --- |
| **cooperate** | يتعاون | collaborate / work together | **compete** (يتنافس) |
| **responsible** | مسؤول | reliable / dependable | **irresponsible** (غير مسؤول) |
| **honest** | صادق / أمين | truthful / sincere | **dishonest** (غير أمين) |
| **confident** | واثق من نفسه | self-assured / certain | **shy / hesitant** (خجول / متردد) |
| **unite** | يوحّد / يتحد | join / bring together | **divide / separate** (يفرّق / يقسّم) |
| **encourage** | يشجّع | motivate / inspire / support | **discourage** (يُحبط / يثبّط) |
| **success** | نجاح | achievement / victory | **failure** (فشل) |
| **fair** | عادل / منصف | just / equal | **unfair / unjust** (ظالم / غير منصف) |
| **achieve** | يحقق / ينجز | accomplish / reach | **fail / lose** (يفشل / يخسر) |
| **respect** | يحترم | admire / value | **disrespect / ignore** (لا يحترم / يتجاهل) |

---

## ثالثًا: البادئات واللاحقات (Prefixes & Suffixes)
تُستخدم البادئات (`Prefixes`) في بداية الكلمة لتغيير معناها (وغالبًا لإعطاء العكس)، بينما تُضاف اللاحقات (`Suffixes`) في نهاية الكلمة لتغيير نوعها (اسم، صفة، ظرف):

| الأداة | النوع | الوظيفة | أمثلة مقررة في الوحدة 12 |
| --- | --- | --- | --- |
| **-ship** | Suffix | تكوّن اسمًا يدل على حالة أو صفة أو مهارة | leader → **leadership** / friend → **friendship** |
| **-tion** | Suffix | تحوّل الفعل إلى اسم (Noun) | cooperate → **cooperation** / motivate → **motivation** / collaborate → **collaboration** / communicate → **communication** |
| **-ment** | Suffix | تحوّل الفعل إلى اسم (Noun) | achieve → **achievement** / encourage → **encouragement** |
| **-ive** | Suffix | تحوّل الفعل إلى صفة (Adjective) | cooperate → **cooperative** / support → **supportive** / initiate → **initiative** |
| **-ence / -ance** | Suffix | تحوّل الصفة أو الفعل إلى اسم | confident → **confidence** / guide → **guidance** |
| **co-** | Prefix | تعني «معًا / بالاشتراك» (together) | **co**operate / **co**llaborate / **co**-worker |
| **ir-** | Prefix | تعطي عكس الصفات التي تبدأ بحرف `r` | responsible → **irresponsible** / regular → **irregular** |
| **dis-** | Prefix | تعطي عكس الكلمة (Opposite) | honest → **dishonest** / encourage → **discourage** / respect → **disrespect** |
| **un-** | Prefix | تعطي عكس الصفة | fair → **unfair** / united → **ununited** |
| **en-** | Prefix | تحوّل الاسم أو الصفة إلى فعل (Verb) | courage → **encourage** / able → **enable** |

---

## رابعًا: الملاحظات اللغوية المهمة وأفخاخ الامتحان (Language Notes & Exam Traps)
1. **`make a decision` / `take a decision` (يتخذ قرارًا)**:
   - نستخدم الفعل **`make`** أو **`take`** مع كلمة `decision`، ولا نستخدم `do` أبدًا!
   - مثال: *A wise leader thinks carefully before **making a decision**.* (خطأ شائع: ~~doing a decision~~).
2. **`responsible for + noun / V-ing` (مسؤول عن)**:
   - حرف الجر الثابت مع `responsible` هو **`for`** ويأتي بعده اسم أو فعل مضاف إليه `-ing`.
   - مثال: *Hossam is **responsible for organizing** the school charity event.*
3. **`work as a team` / `work in a team` (يعمل كفريق واحد)**:
   - مثال: *When we **work as a team**, we finish faster and learn from each other.*
4. **`encourage + object + to + inf.` (يشجّع شخصًا على أن...)**:
   - في الإثبات نستخدم `encourage + مفعول + to + المصدر`، أما عكسها `discourage` فيأخذ `from + V-ing`!
   - مثال: *Our coach **encourages us to trust** each other.*
   - مثال عكسي: *Bad criticism **discourages students from trying** again.*
5. **`lead to + noun / V-ing` (يؤدي إلى)**:
   - **فخ امتحاني شهير!** كلمة `to` هنا **حرف جر** وليست أداة مصدر؛ لذلك يأتي بعدها **اسم** أو **`V-ing`** وليس فعلًا في المصدر!
   - مثال صحيح: *Good communication **leads to solving** conflicts quickly.* (وليس ~~leads to solve~~).
   - مثال بالاسم: *Teamwork **leads to success**.*
6. **الفرق بين `affect` (فعل) و `effect` (اسم)**:
   - **`affect`** (فعل = يؤثر على): لا يأخذ حرف جر بعده مباشرةً.
     - مثال: *A leader's attitude directly **affects** the whole team.*
   - **`effect`** (اسم = تأثير): يُستخدم غالبًا في التعبير **`have an effect on`**.
     - مثال: *Positive words **have a great effect on** team motivation.*
7. **الفرق بين `advice` (اسم لا يُعد) و `advise` (فعل)**:
   - **`advice`** (بالحرف `c`): اسم **لا يُعد (uncountable)**، لا يُجمع بـ `s` ولا يسبقه `a / an`، بل نقول **`a piece of advice`** أو **`some advice`**.
     - مثال: *My father gave me **some useful advice** about leadership.* (خطأ: ~~an advice / advices~~).
   - **`advise`** (بالحرف `s`): فعل بمعنى «ينصح»، ويأخذ الصيغة **`advise + object + to + inf.`** أو **`advise + V-ing`**.
     - مثال: *The mentor **advised us to listen** before speaking.*

---

## خامسًا: ملخص نصوص القراءة (Reading Overview — Egyptian Leaders & Teamwork Stories)
### ١. قادة مصريون في التاريخ (Egyptian Leaders in History)
- يُبرز المنهج أن القيادة الحقيقية لا تعني إصدار الأوامر فقط، بل تعني **الرؤية (vision)** و**خدمة المجتمع (serving the community)** و**إلهام الآخرين (inspiring others)**:
  - **الملكة حتشبسوت (Queen Hatshepsut)**: قادت مصر برؤية سلمية وتجارية عظيمة، فأرسلت البعثات التجارية وشيدت المعابد وحققت ازدهارًا تاريخيًا.
  - **الدكتور مجدي يعقوب (Dr. Magdi Yacoub)**: نموذج للقيادة الطبية والعمل التطوعي؛ أسّس مركز أسوان للقلب ليقدم العلاج المجاني للأطفال ويدرّب أجيالًا من الأطباء المصريين بروح الفريق الواحد.
  - **الدكتور أحمد زويل (Dr. Ahmed Zewail)** و**سميرة موسى (Samira Moussa)**: قادة في العلم والبحث؛ أثبتوا أن الإصرار والمبادرة والعمل الجماعي في المختبرات تحقق إنجازات عالمية ترفع اسم مصر.
- **صفات القائد الناجح المستخلصة من النصوص**:
  - يمتلك رؤية واضحة، يتحلى بالصدق والعدل (`honesty & fairness`)، يوزع المهام بذكاء (`delegates tasks`)، يحترم آراء الجميع، يحل النزاعات بالحل الوسط (`conflict resolution & compromise`)، ويتحمل المسؤولية عند حدوث الخطأ.

### ٢. قصص العمل الجماعي (Teamwork Stories)
- تؤكد نصوص الوحدة أن الإنجازات الكبرى — مثل تنظيم مشروع مجتمعي لتنظيف وتشجير الحي، أو الفوز بمسابقة علمية أو رياضية — لا يصنعها فرد واحد مهما كان موهوبًا، بل يصنعها فريق متماسك يوزّع الأدوار بحسب مهارة كل عضو.
- عند ظهور خلاف في الرأي داخل الفريق، يتدخل القائد ليُنصت للطرفين ويقودهما إلى **حل وسط عادل (`compromise`)** يحافظ على **الوحدة (`unity`)** ويقود الجميع نحو الهدف المشترك (`common goal`).

---

## سادسًا: مهارات المحادثة وكتابة الفقرة الإنشائية (Dialogue & Paragraph Tips)
### ١. نصائح سؤال المحادثة (Complete the Dialogue)
- عند مناقشة موضوع القيادة أو مشروع جماعي، استخدم هذه التعبيرات الجاهزة:
  - للسؤال عن الرأي: *What makes a good leader in your opinion?*
  - لإبداء الرأي: *In my opinion, a good leader should be fair, honest, and cooperative.*
  - للموافقة والتشجيع: *I totally agree with you! Teamwork really makes hard tasks easier.*
  - لتقديم اقتراح لحل خلاف: *Why don't we divide the tasks fairly and listen to everyone's ideas?*

### ٢. نموذج إرشادي لسؤال الفقرة الإنشائية (Paragraph — 110 words)
- **الموضوع الأول: `The Qualities of a Good Leader` (صفات القائد الجيد)**
  - ابدأ بجملة رئيسية واضحة: *A good leader plays a vital role in guiding any team toward success.*
  - اعرض 4 صفات مع أمثلة من مفردات الوحدة: `honesty`, `fairness`, `clear vision`, `good communication`, `delegating tasks`, `encouraging others`, `solving conflicts peacefully`.
  - اختم برسالة قوية: *In short, true leadership is about inspiring people and helping the whole community grow together.*
- **الموضوع الثاني: `The Importance of Teamwork` (أهمية العمل الجماعي)**
  - ابدأ بجملة جذابة: *Teamwork is one of the most important keys to achieving great goals in life.*
  - اشرح الفوائد: تقسيم المهام (`sharing responsibility`)، تبادل الأفكار (`sharing creative ideas`)، توفير الوقت، بناء الثقة والاحترام (`building trust and respect`)، والتغلب على الصعوبات بالوحدة (`unity`).
  - اختم بخلاصة: *When people cooperate and support each other, nothing is impossible to accomplish.*
MD;

        $mindmap = C::node(
            'e11-root',
            'Unit 12: القيادة والعمل الجماعي (Leadership & Teamwork)',
            'مفردات القيادة والعمل الجماعي، المترادفات والمتضادات، البادئات واللاحقات، الملاحظات اللغوية، نصوص القادة المصريين، ومهارات المحادثة والفقرة.',
            [
                C::node(
                    'e11-b1',
                    'مفردات القيادة (Leadership Vocab)',
                    'أهم الكلمات التي تصف القائد وصفاته ومسؤولياته داخل الفريق والمجتمع.',
                    [
                        C::node('e11-b1-1', 'القيادة والرؤية (Leader & Vision)', 'leader, leadership, vision, inspire, motivate, motivation, guide, guidance.'),
                        C::node('e11-b1-2', 'القرار والتفويض (Decision & Delegate)', 'make/take a decision, responsibility, responsible, organize, delegate, initiative.'),
                        C::node('e11-b1-3', 'القيم والقدوة (Values & Role Model)', 'honesty, fairness, respect, trust, confidence, confident, role model.'),
                    ]
                ),
                C::node(
                    'e11-b2',
                    'مفردات العمل الجماعي (Teamwork Vocab)',
                    'مفردات التعاون وبناء الفريق وحل النزاعات وتحقيق الأهداف المشتركة.',
                    [
                        C::node('e11-b2-1', 'التعاون والوحدة (Cooperate & Unity)', 'teamwork, cooperate, cooperation, cooperative, collaborate, collaboration, unity.'),
                        C::node('e11-b2-2', 'التواصل والدعم (Support & Volunteer)', 'communication, support, encourage, volunteer, community.'),
                        C::node('e11-b2-3', 'حل الخلاف والإنجاز (Compromise & Achieve)', 'conflict resolution, compromise, goal, aim, achieve, accomplish, achievement.'),
                    ]
                ),
                C::node(
                    'e11-b3',
                    'المترادفات والمتضادات والاشتقاقات',
                    'العلاقات الدلالية وتكوين الكلمات بالبادئات واللاحقات المطلوبة في أسئلة الاختياري.',
                    [
                        C::node('e11-b3-1', 'المترادفات (Synonyms)', 'cooperate = collaborate / encourage = motivate / achieve = accomplish / fair = just.'),
                        C::node('e11-b3-2', 'المتضادات (Antonyms)', 'cooperate × compete / responsible × irresponsible / unite × divide / confident × shy / success × failure.'),
                        C::node('e11-b3-3', 'البادئات واللاحقات (Affixes)', 'Suffixes: -ship, -tion, -ment, -ive, -ence | Prefixes: co-, ir-, dis-, un-, en-.'),
                    ]
                ),
                C::node(
                    'e11-b4',
                    'الملاحظات اللغوية (Language Notes)',
                    'التعبيرات الثابتة والفروق الدقيقة التي تتكرر كأفخاخ في امتحان الشهادة الإعدادية.',
                    [
                        C::node('e11-b4-1', 'make a decision & responsible for', 'نقول make/take a decision (وليس do)، و responsible for + noun/V-ing، و work as a team.'),
                        C::node('e11-b4-2', 'lead to & encourage + obj + to', 'lead to يتبعها noun أو V-ing (لأن to حرف جر)، و encourage + مفعول + to + inf.'),
                        C::node('e11-b4-3', 'affect/effect & advice/advise', 'affect فعل و effect اسم (have an effect on)؛ advice اسم لا يُعد و advise فعل.'),
                    ]
                ),
                C::node(
                    'e11-b5',
                    'القراءة والمهارات (Reading & Writing)',
                    'تطبيق المفردات في نصوص القادة المصريين وقصص العمل الجماعي والمحادثة والفقرة.',
                    [
                        C::node('e11-b5-1', 'قادة مصريون في التاريخ', 'نماذج مشرفة مثل حتشبسوت ود. مجدي يعقوب ود. أحمد زويل في الرؤية والعلم وخدمة المجتمع.'),
                        C::node('e11-b5-2', 'قصص العمل الجماعي', 'توزيع الأدوار والإنصات المتبادل وحل الخلاف بالحل الوسط لتحقيق أهداف كبرى.'),
                        C::node('e11-b5-3', 'المحادثة والفقرة الإنشائية', 'تعبيرات إبداء الرأي والموافقة، ونموذجا The Qualities of a Good Leader و The Importance of Teamwork.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e11-q01',
                1,
                'Choose the correct answer: Great projects succeed when all members show strong ____ and work together.',
                ['failure', 'teamwork', 'laziness', 'conflict'],
                1,
                'كلمة teamwork تعني «العمل الجماعي»، وهي التي تناسب سياق نجاح المشاريع الكبرى عبر العمل معًا (work together).',
                'easy'
            ),
            C::mcq(
                'p3en-e11-q02',
                2,
                'Choose the correct answer: A true leader always has a clear ____ for the future of the team.',
                ['complaint', 'mistake', 'vision', 'silence'],
                2,
                'كلمة vision تعني «رؤية مستقبلية وبصيرة»، وهي من أهم صفات القائد الناجح.',
                'easy'
            ),
            C::mcq(
                'p3en-e11-q03',
                3,
                'Choose the correct answer: Good managers ____ tasks fairly so that one person does not carry all the work.',
                ['delegate', 'hide', 'refuse', 'ignore'],
                0,
                'الفعل delegate يعني «يفوّض أو يوزّع المهام» على أعضاء الفريق بدلًا من أن يقوم شخص واحد بكل العمل.',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q04',
                4,
                'Choose the correct answer: Dr. Magdi Yacoub is a great ____ for young Egyptian doctors because of his service and kindness.',
                ['competitor', 'stranger', 'audience', 'role model'],
                3,
                'تعبير role model يعني «قدوة أو مثل أعلى»، ويناسب وصف د. مجدي يعقوب للشباب والأطباء.',
                'easy'
            ),
            C::mcq(
                'p3en-e11-q05',
                5,
                'Choose the correct answer: Salma took the ____ to start a recycling club at her school without waiting to be asked.',
                ['excuse', 'initiative', 'argument', 'delay'],
                1,
                'تعبير take the initiative يعني «يبادر / يأخذ زمام المبادرة» دون انتظار أن يطلب منه أحد.',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q06',
                6,
                'Choose the correct answer: When two teammates disagree, reaching a fair ____ helps keep the group united.',
                ['compromise', 'punishment', 'barrier', 'failure'],
                0,
                'كلمة compromise تعني «حل وسط» يُرضي الطرفين عند الخلاف ويحافظ على وحدة الفريق.',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q07',
                7,
                'Choose the correct answer: Stories of Egyptian heroes ____ students to work hard and serve their country.',
                ['discourage', 'divide', 'forbid', 'inspire'],
                3,
                'الفعل inspire يعني «يُلهم»، وهو ما تفعله قصص الأبطال والقادة المصريين في نفوس الطلاب.',
                'easy'
            ),
            C::mcq(
                'p3en-e11-q08',
                8,
                'Choose the correct answer: Many teenagers ____ at local charities to help clean parks and plant trees for their community.',
                ['compete', 'complain', 'volunteer', 'escape'],
                2,
                'الفعل volunteer يعني «يتطوّع» للعمل الخيري وخدمة المجتمع المحلي (community) دون مقابل.',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q09',
                9,
                'Choose the correct answer: Through unity and determination, the school robotics team was able to ____ an amazing goal.',
                ['accomplish', 'destroy', 'abandon', 'postpone'],
                0,
                'الفعل accomplish مرادف لـ achieve ويعني «يُنجز أو يحقق» هدفًا عظيمًا.',
                'hard'
            ),
            C::mcq(
                'p3en-e11-q10',
                10,
                'Choose the correct synonym: The word "cooperate" has the same meaning as ____.',
                ['compete', 'collaborate', 'separate', 'disagree'],
                1,
                'الفعل cooperate (يتعاون) يرادفه collaborate (يتعاون ويتشارك في عمل)، بينما compete تعني يتنافس.',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q11',
                11,
                'Choose the correct antonym: The opposite of the adjective "responsible" is ____.',
                ['unresponsible', 'disresponsible', 'inresponsible', 'irresponsible'],
                3,
                'الصفات التي تبدأ بحرف r مثل responsible نُكوّن عكسها غالبًا بإضافة البادئة ir- فتصبح irresponsible.',
                'easy'
            ),
            C::mcq(
                'p3en-e11-q12',
                12,
                'Choose the correct antonym: Parents should encourage their children, not ____ them when they make a mistake.',
                ['motivate', 'support', 'discourage', 'guide'],
                2,
                'مضاد الفعل encourage (يشجّع) هو discourage (يُحبط أو يثبّط العزيمة).',
                'easy'
            ),
            C::mcq(
                'p3en-e11-q13',
                13,
                'Choose the correct antonym: A wise leader tries to unite people; a selfish one may ____ them.',
                ['divide', 'join', 'gather', 'respect'],
                0,
                'مضاد الفعل unite (يوحّد) هو divide (يفرّق أو يقسّم).',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q14',
                14,
                'Choose the correct antonym: Omar used to be too ____ to speak in public, but now he is very confident.',
                ['honest', 'shy', 'fair', 'brave'],
                1,
                'مضاد الصفة confident (واثق من نفسه) هو shy (خجول) أو hesitant (متردد).',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q15',
                15,
                'Choose the correct suffix: We add the suffix "____" to the noun "leader" to form the noun meaning the skill of leading.',
                ['-ment', '-ive', '-ship', '-tion'],
                2,
                'بإضافة اللاحقة -ship إلى الكلمة leader تتكون الكلمة leadership بمعنى «القيادة» (مثل friend → friendship).',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q16',
                16,
                'Choose the correct prefix: Adding the prefix "____" to "honest" gives its opposite meaning.',
                ['co-', 'en-', 'ir-', 'dis-'],
                3,
                'البادئة dis- تُضاف إلى honest لتكوين المضاد dishonest (غير أمين / غير صادق).',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q17',
                17,
                'Choose the correct suffix: To change the verb "cooperate" into an adjective describing a helpful person, we add "____".',
                ['-ive', '-ship', '-ment', '-ence'],
                0,
                'اللاحقة -ive تحوّل الفعل cooperate إلى الصفة cooperative (متعاون).',
                'hard'
            ),
            C::mcq(
                'p3en-e11-q18',
                18,
                'Choose the correct answer: You should think about all the facts before you ____ an important decision.',
                ['do', 'say', 'make', 'win'],
                2,
                'المتلازمة اللفظية الصحيحة هي make a decision أو take a decision (وليس do a decision).',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q19',
                19,
                'Choose the correct answer: Good planning and teamwork always lead to ____ outstanding results.',
                ['achieve', 'achieving', 'achieved', 'achieves'],
                1,
                'فخ امتحاني شهير: كلمة to في تعبير lead to حرف جر، ولذلك يأتي بعدها V-ing (achieving) أو اسم وليس المصدر.',
                'hard'
            ),
            C::mcq(
                'p3en-e11-q20',
                20,
                'Choose the correct answer: Positive leadership has a strong ____ on students\' confidence and motivation.',
                ['affect', 'affected', 'affecting', 'effect'],
                3,
                'بعد الصفة strong وفي التعبير have an effect on نحتاج إلى الاسم effect (تأثير)، أما affect فهي فعل لا يأخذ on.',
                'hard'
            ),
            C::mcq(
                'p3en-e11-q21',
                21,
                'Choose the correct answer: My coach gave me ____ valuable advice before the final match.',
                ['some', 'a', 'an', 'many'],
                0,
                'كلمة advice اسم لا يُعد (uncountable)، لذلك لا تأخذ a أو an أو many، بل نستخدم معها some أو a piece of.',
                'hard'
            ),
            C::mcq(
                'p3en-e11-q22',
                22,
                'Choose the correct answer: Huda is responsible ____ organizing the school volunteer campaign this month.',
                ['at', 'on', 'for', 'with'],
                2,
                'الصفة responsible تتبع دائمًا بحرف الجر for ثم اسم أو V-ing: responsible for organizing.',
                'medium'
            ),
            C::mcq(
                'p3en-e11-q23',
                23,
                'Choose the correct answer: Our teacher always encourages us ____ our ideas respectfully during group discussions.',
                ['sharing', 'to share', 'shared', 'share'],
                1,
                'التركيب الصحيح للفعل encourage هو: encourage + مفعول + to + المصدر (encourages us to share).',
                'easy'
            ),
            C::mcq(
                'p3en-e11-q24',
                24,
                'Choose the best dialogue response: A: "What is the best way to solve a disagreement inside our team?" B: "____."',
                [
                    'We should stop talking to each other forever',
                    'One student should shout until everyone agrees',
                    'We should ignore the problem and quit the project',
                    'We should listen calmly to everyone and find a fair compromise',
                ],
                3,
                'أسلوب حل النزاعات (conflict resolution) في العمل الجماعي يعتمد على الإنصات الهادئ والوصول إلى حل وسط عادل (compromise).',
                'medium'
            ),
            C::tf(
                'p3en-e11-q25',
                25,
                'The verbs "cooperate" and "collaborate" are synonyms, while "compete" is their antonym.',
                true,
                'عبارة صحيحة؛ فكلمتا cooperate و collaborate مترادفتان بمعنى «يتعاون»، بينما مضادهما هو compete (يتنافس).',
                'easy'
            ),
            C::tf(
                'p3en-e11-q26',
                26,
                'The noun "advice" is a countable noun, so we can correctly say "He gave me three good advices."',
                false,
                'عبارة خاطئة؛ لأن advice اسم غير معدود (uncountable) لا يُجمع بـ s، والصحيح أن نقول three pieces of advice.',
                'medium'
            ),
            C::tf(
                'p3en-e11-q27',
                27,
                'In the sentence "Hard work leads to achieving our goals", using V-ing after "lead to" is grammatically correct.',
                true,
                'عبارة صحيحة؛ لأن to في التعبير lead to حرف جر، فيتبعه اسم أو فعل مضاف إليه -ing.',
                'medium'
            ),
            C::tf(
                'p3en-e11-q28',
                28,
                'In English collocations, we say "do a decision" instead of "make a decision".',
                false,
                'عبارة خاطئة؛ فالمتلازمة الصحيحة هي make a decision أو take a decision، ولا نستخدم do مع decision أبدًا.',
                'easy'
            ),
            C::tf(
                'p3en-e11-q29',
                29,
                'An effective leader listens to team members, delegates tasks wisely, and builds trust through honesty and fairness.',
                true,
                'عبارة صحيحة؛ فالقائد الفعّال ينصت لفريقه ويوزع المهام بحكمة ويبني الثقة عبر الصدق والعدل.',
                'easy'
            ),
            C::tf(
                'p3en-e11-q30',
                30,
                'The word "affect" is a noun meaning (تأثير), while "effect" is a verb meaning (يؤثر على).',
                false,
                'عبارة خاطئة؛ العكس تمامًا هو الصحيح: affect فعل بمعنى «يؤثر على»، بينما effect اسم بمعنى «تأثير».',
                'hard'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e11',
            'moe-p3-t2-en-e11',
            'Unit 12: مفردات ونصوص القيادة والعمل الجماعي (Leadership & Teamwork)',
            'المفردات والقراءة',
            self::UNIT_TITLE,
            'ypfdHsSRNCc',
            69,
            'More English - Mai Magedy',
            $contentAr,
            $mindmap,
            $questions
        );
    }

    /**
     * Lesson 12: Unit 12 — Grammar: Reported Speech (Statements & Imperatives).
     *
     * @return array{lesson: array<string, mixed>, exam: array<string, mixed>}
     */
    private static function lesson12ReportedSpeechGrammar(): array
    {
        $contentAr = <<<'MD'
## أولاً: القسم الأول — الجمل الخبرية في الكلام المنقول (Reported Statements)
نستخدم **الكلام المنقول (Reported / Indirect Speech)** لنقل ما قاله شخص آخر دون استخدام علامات التنصيص (`" ... "`). لتحويل أي جملة خبرية من مباشر إلى غير مباشر، نمر بأربع خطوات منظّمة:

### ١. اختيار فعل التقرير (Reporting Verbs: `said` vs `told`)
- **`said (that)`**: **لا يأتي بعدها مفعول به مباشرًا**!
  - Direct: *Ali said, "I love teamwork."*
  - Indirect: *Ali **said (that)** he loved teamwork.*
  - (تنبيه: لا نقول أبدًا ~~Ali said me~~! وإذا وُجدت `said to + مفعول` في المباشر نحولها إلى **`told + مفعول`**).
- **`told + Object + (that)`**: **يجب أن يتبعها مفعول به مباشرةً** (مثل `me / him / her / us / them / Mona`) بدون حرف الجر `to`!
  - Direct: *Salma said to us, "We will win."*
  - Indirect: *Salma **told us (that)** they would win.*
  - (تنبيه: لا نقول أبدًا ~~Salma told that~~ ولا ~~Salma told to us~~!).
- **أفعال قول أخرى شائعة في الجمل الخبرية** (تحل محل `said` لإظهار معنى أدق ولا تحتاج مفعولًا):
  - **`explained (that)`** (شرح/أوضح) | **`promised (that)`** (وعد) | **`added (that)`** (أضاف) | **`complained (that)`** (اشتكى) | **`admitted (that)`** (اعترف) | **`announced (that)`** (أعلن).
  - بينما الفعل **`informed + object + (that)`** (أبلغ) يأخذ مفعولًا مثل `told`.

---

### ٢. جدول تحويل الأزمنة والأفعال الناقصة (Complete Tense Backshift Table)
عندما يكون فعل القول في **الماضي (`said / told / explained`)**، نرجع بزمن الجملة خطوة واحدة إلى الوراء (**Backshift**):

| الزمن في المباشر (Direct Speech) | الزمن في غير المباشر (Reported Speech) | مثال تطبيقي كامل (Direct → Indirect) |
| --- | --- | --- |
| **Present Simple** (`work / works / am-is-are`) | **Past Simple** (`worked / was-were`) | *"I **lead** the team."* → He said he **led** the team. |
| **Present Continuous** (`am / is / are + V-ing`) | **Past Continuous** (`was / were + V-ing`) | *"We **are planning** the event."* → They said they **were planning** the event. |
| **Past Simple** (`worked / won / went`) | **Past Perfect** (`had + p.p.`) | *"I **won** the prize yesterday."* → She said she **had won** the prize the day before. |
| **Present Perfect** (`have / has + p.p.`) | **Past Perfect** (`had + p.p.`) | *"We **have finished** the project."* → They told me they **had finished** the project. |
| **Past Continuous** (`was / were + V-ing`) | **Past Perfect Continuous** (`had been + V-ing`) | *"I **was studying** at 8."* → He said he **had been studying** at 8. |
| **`will + inf.`** | **`would + inf.`** | *"I **will help** you tomorrow."* → He promised he **would help** me the next day. |
| **`can + inf.`** | **`could + inf.`** | *"We **can solve** this conflict."* → They said they **could solve** that conflict. |
| **`may + inf.`** | **`might + inf.`** | *"She **may join** our club."* → He said she **might join** their club. |
| **`must / have to / has to`** | **`had to + inf.`** | *"You **must respect** the rules."* → The coach told us we **had to respect** the rules. |

- **ملحوظة مهمة**: الأفعال الناقصة **`would / could / should / might / ought to / had better`** لا تتغير عند التحويل إلى غير المباشر.

---

### ٣. جدول تحويل الضمائر وظروف الزمان والمكان (Pronouns, Time & Place Changes)
1. **تحويل الضمائر وصفات الملكية حسب المتكلم والمخاطب**:
   - `I → he / she` | `me → him / her` | `my → his / her`
   - `we → they` | `us → them` | `our → their`
   - `you / your` تتغير حسب الشخص المخاطب (المفعول بعد `told`).
2. **جدول تحويل ظروف الزمان والمكان والإشارة (Direct → Indirect)**:

| المباشر (Direct) | غير المباشر (Indirect) | المباشر (Direct) | غير المباشر (Indirect) |
| --- | --- | --- | --- |
| **`now`** | **`then` / `at that time`** | **`next week / year`** | **`the following week / year`** |
| **`today`** | **`that day`** | **`last week / month`** | **`the previous week` / `the week before`** |
| **`tonight`** | **`that night`** | **`... ago`** | **`... before`** |
| **`tomorrow`** | **`the next day` / `the following day`** | **`here`** | **`there`** |
| **`yesterday`** | **`the day before` / `the previous day`** | **`this` / `these`** | **`that` / `those`** |

---

### ٤. متى لا نحوّل الزمن إلى الماضي؟ (When NOT to Backshift — 3 Golden Exceptions)
نُبقي زمن الفعل كما هو **دون إرجاعه للماضي** (مع استمرار تغيير الضمائر فقط!) في ثلاث حالات امتحانية ذهبية:
1. **إذا كان فعل القول في المضارع أو المستقبل (`says / tells / has said / will say`)**:
   - Direct: *Mona **says**, "I **am** ready to lead."*
   - Indirect: *Mona **says** (that) she **is** ready to lead.* (لم تتحول `am` إلى `was` لأن `says` مضارع!).
2. **إذا كانت الجملة تعبّر عن حقيقة علمية أو عامة ثابتة (Scientific / General Facts)**:
   - Direct: *The teacher said, "The sun **rises** in the east."*
   - Indirect: *The teacher said that the sun **rises** in the east.*
3. **إذا كان الكلام قد قيل منذ لحظة وجيزة (`said just now` / `a moment ago` / `a short time ago`)**:
   - Direct: *Omar **said just now**, "I **am waiting** outside."*
   - Indirect: *Omar **said just now** that he **is waiting** outside.*

---

## ثانيًا: القسم الثاني — الجملة الأمرية والطلب والنصيحة والتحذير (Reported Imperatives)
عند نقل **الأمر (Order)** أو **الطلب (Request)** أو **النصيحة (Advice)** أو **التحذير (Warning)**، **لا نستخدم `that` ولا نستخدم فاعلًا بعد فعل التقرير**، بل نستخدم التركيب المباشر **`to + inf.`** للإثبات و **`not to + inf.`** للنفي!

### ١. الأمر والطلب المثبت (Positive Imperative)
- **القاعدة**:
  `Subject + told / ordered / asked / advised / instructed / encouraged / reminded / begged + Object + to + inf.`
- **أمثلة تطبيقية**:
  - Direct: *The coach said to us, "**Work** together as a team."*
  - Indirect: *The coach **told / advised us to work** together as a team.*
  - Direct: *Heba said to me, "**Please, help** me organize the files."*
  - Indirect: *Heba **asked me to help** her organize the files.* (لاحظ حذف كلمة `please`!).

### ٢. الأمر والطلب والتحذير المنفي (Negative Imperative: `Don't ...` / `Never ...`)
- **القاعدة**:
  `Subject + told / ordered / asked / advised / warned + Object + NOT to + inf.`
- **أمثلة تطبيقية**:
  - Direct: *She said to him, "**Don't give** up."*
  - Indirect: *She **told / advised him not to give** up.*
  - Direct: *The guide said to the tourists, "**Never touch** the ancient statues."*
  - Indirect: *The guide **warned the tourists not to touch** the ancient statues.*
- **تحذير امتحاني خطير جدًا**:
  - الترتيب الصحيح الوحيد في النفي هو **`not to + inf.`**!
  - يُمنع منعًا باتًا كتابة ~~`to not + inf.`~~ أو ~~`didn't to + inf.`~~ أو ~~`don't to + inf.`~~!

### ٣. جدول شامل لتحويل الجمل الأمرية واختيار فعل التقرير المناسب حسب السياق

| نوع الجملة في المباشر | الكلمات الدالة في المباشر | فعل التقرير المناسب | مثال كامل (Direct → Indirect) |
| --- | --- | --- | --- |
| **أمر رسمي / تعليمات (Order / Instruction)** | فعل أمر من صاحب سلطة (ضابط، مدرب، معلم) | **`ordered / told / instructed`** | *The captain said to the players, "Run faster."* → *The captain **ordered** the players **to run** faster.* |
| **طلب مهذّب (Polite Request)** | `Please ...` / `Could you ...?` | **`asked / requested`** (ونحذف `please`) | *Mom said to Ali, "Please, tidy your room."* → *Mom **asked** Ali **to tidy** his room.* |
| **نصيحة وتشجيع (Advice / Encouragement)** | `Study hard` / `You should...` / `Don't waste...` | **`advised / encouraged`** | *The doctor said to him, "Exercise daily."* → *The doctor **advised** him **to exercise** daily.* |
| **تحذير من خطر (Warning)** | `Be careful!` / `Don't touch...` / `Never...` | **`warned`** (+ `not to` / `to`) | *Dad said to us, "Don't play near the fire."* → *Dad **warned** us **not to play** near the fire.* |
| **تذكير (Reminder)** | `Don't forget to ...` / `Remember to ...` | **`reminded`** | *She said to me, "Don't forget to bring the map."* → *She **reminded** me **to bring** the map.* |
| **رجاء وتوسّل (Urgent Plea)** | `Please, please ...!` | **`begged`** | *The child said to his father, "Please, buy me this toy!"* → *The child **begged** his father **to buy** him that toy.* |

---

## ثالثًا: أشهر أفخاخ امتحان الشهادة الإعدادية وطرق تجنبها (Common Exam Traps)
1. **فخ `said` مقابل `told`**:
   - انظر لما بعد الفراغ مباشرةً: إذا وجدت مفعولًا (اسم شخص أو ضمير مفعول مثل `me / us / Mona`) اختر **`told`** (أو `asked / advised / warned` في الأمر).
   - إذا وجدت فاعل جملة جديدة أو `that` مباشرةً بدون مفعول، اختر **`said`**.
2. **فخ ترتيب النفي في الجملة الأمرية (`not to` vs `to not`)**:
   - في سؤال تصحيح الخطأ أو الاختياري: *The teacher warned us **(not to make)** noise* — ضع `not` قبل `to` دائمًا، واحذف `Don't / Never` تمامًا.
3. **فخ نسيان تحويل الضمائر وصفات الملكية**:
   - *Nada said, "**My** team won."* → *Nada said that **her** team had won.* (وليس ~~my team~~).
   - *The students said, "**Our** project is ready."* → *The students said that **their** project was ready.*
4. **فخ ربط ظرف الزمان بالزمن الصحيح في الاختياري**:
   - وجود **`the day before / the previous week`** في الجملة المنقولة يرجّح اختيار **الماضي التام (`had + p.p.`)**.
   - وجود **`the following day / the next week`** يرجّح اختيار **`would + inf.`** أو **الماضي المستمر (`was/were + V-ing`)**.
   - وجود **`then / at that moment`** يرجّح اختيار **الماضي المستمر (`was/were + V-ing`)**.
5. **فخ إرجاع الزمن رغم وجود استثناء**:
   - انتبه لفعل القول في أول الجملة! إذا كان **`says / tells`** أو معه **`just now`**، أو كانت الجملة حقيقة علمية (`Water boils at 100°C`)، **لا تحوّل الزمن للماضي**!
MD;

        $mindmap = C::node(
            'e12-root',
            'Unit 12: الكلام المنقول (Reported Statements & Imperatives)',
            'قواعد تحويل الجمل الخبرية والأمرية والطلب والنصيحة والتحذير من المباشر إلى غير المباشر، والاستثناءات وأفخاخ الامتحان.',
            [
                C::node(
                    'e12-b1',
                    'الجمل الخبرية وأفعال القول',
                    'أساسيات نقل الجملة الخبرية والفرق بين أفعال القول وتحويل الضمائر.',
                    [
                        C::node('e12-b1-1', 'الفرق بين said و told', 'said (that) بدون مفعول، بينما told + object + (that) تتطلب مفعولًا مباشرةً بلا to.'),
                        C::node('e12-b1-2', 'أفعال قول بديلة (Reporting Verbs)', 'explained, promised, added, complained, admitted (بلا مفعول) و informed + object.'),
                        C::node('e12-b1-3', 'تحويل الضمائر والملكية', 'I → he/she، we → they، my → his/her، our → their، و you/your حسب المخاطب.'),
                    ]
                ),
                C::node(
                    'e12-b2',
                    'تحويل الأزمنة والأفعال الناقصة',
                    'قاعدة الرجوع بالزمن خطوة للوراء (Tense Backshift) مع فعل القول الماضي.',
                    [
                        C::node('e12-b2-1', 'تحويل المضارع للماضي', 'Present Simple → Past Simple | Present Continuous → Past Continuous.'),
                        C::node('e12-b2-2', 'التحويل إلى الماضي التام', 'Past Simple → Past Perfect (had + p.p.) | Present Perfect → Past Perfect.'),
                        C::node('e12-b2-3', 'الأفعال الناقصة (Modals)', 'will → would | can → could | may → might | must / have to → had to.'),
                    ]
                ),
                C::node(
                    'e12-b3',
                    'الظروف الزمنية والاستثناءات',
                    'تغييرات الزمان والمكان والإشارة، والحالات التي لا يتغير فيها الزمن.',
                    [
                        C::node('e12-b3-1', 'ظروف الزمان (Time Shifts)', 'now → then | today → that day | tomorrow → the following day | yesterday → the day before | ago → before.'),
                        C::node('e12-b3-2', 'المكان والإشارة (Place Shifts)', 'here → there | this → that | these → those | tonight → that night.'),
                        C::node('e12-b3-3', 'متى لا نحول الزمن؟ (Exceptions)', 'مع فعل قول مضارع (says/tells)، أو حقائق علمية ثابتة، أو كلام قيل للتو (just now).'),
                    ]
                ),
                C::node(
                    'e12-b4',
                    'الجملة الأمرية والطلب والنصيحة',
                    'تحويل الأمر المثبت والمنفي والطلب المهذب والنصيحة والتحذير بـ to / not to.',
                    [
                        C::node('e12-b4-1', 'الأمر المثبت (Positive)', 'Subject + told/ordered/asked/advised + Object + to + inf. (مع حذف please في الطلب).'),
                        C::node('e12-b4-2', 'الأمر المنفي (Negative)', 'Subject + told/ordered/advised/warned + Object + NOT to + inf. (وحذف Don\'t / Never).'),
                        C::node('e12-b4-3', 'أفعال السياق (Context Verbs)', 'ordered للأمر، asked للطلب، advised للنصيحة، warned للتحذير، reminded للتذكير، begged للرجاء.'),
                    ]
                ),
                C::node(
                    'e12-b5',
                    'أفخاخ امتحان الشهادة الإعدادية',
                    'أكثر الأخطاء شيوعًا في أسئلة الاختياري وتصحيح الخطأ وكيفية تفاديها.',
                    [
                        C::node('e12-b5-1', 'فخ not to مقابل to not', 'النفي الصحيح دائمًا not to + inf. وليس to not ولا didn\'t to.'),
                        C::node('e12-b5-2', 'فخ said me و told that', 'لا نضع مفعولًا بعد said مباشرةً ولا نحذف المفعول بعد told.'),
                        C::node('e12-b5-3', 'دلائل الأزمنة في الاختياري', 'the day before ← had + p.p. | the following day ← would + inf. | then ← was/were + V-ing.'),
                    ]
                ),
            ]
        );

        $questions = [
            C::mcq(
                'p3en-e12-q01',
                1,
                'Choose the correct answer: The coach ____ us that teamwork was the key to winning the cup.',
                ['said', 'spoke', 'told', 'talked'],
                2,
                'لوجود مفعول مباشر بعد الفراغ (us) نختار told؛ لأن said لا يتبعها مفعول مباشر بدون حرف الجر to.',
                'easy'
            ),
            C::mcq(
                'p3en-e12-q02',
                2,
                'Choose the correct answer: Mona ____ that she enjoyed volunteering in her community.',
                ['said', 'told', 'asked', 'ordered'],
                0,
                'لا يوجد مفعول به بعد الفراغ، بل جاءت أداة الربط that مباشرةً، ولذلك نستخدم said وليس told.',
                'easy'
            ),
            C::mcq(
                'p3en-e12-q03',
                3,
                'Choose the correct answer: Kareem said that he ____ hard with his team every week.',
                ['works', 'working', 'has worked', 'worked'],
                3,
                'فعل القول said في الماضي، فيتحول المضارع البسيط (works) إلى ماضٍ بسيط (worked).',
                'easy'
            ),
            C::mcq(
                'p3en-e12-q04',
                4,
                'Choose the correct answer: Heba told me that she ____ a presentation on Egyptian leaders then.',
                ['prepares', 'was preparing', 'is preparing', 'will prepare'],
                1,
                'الكلمة then أصلها now (مضارع مستمر)؛ وعند التحويل مع فعل القول الماضي told يصبح الزمن ماضيًا مستمرًا (was preparing).',
                'easy'
            ),
            C::mcq(
                'p3en-e12-q05',
                5,
                'Choose the correct answer: Tariq said that his team ____ the science competition the day before.',
                ['had won', 'wins', 'will win', 'is winning'],
                0,
                'وجود the day before (أصلها yesterday) مع فعل القول الماضي said يدل على تحويل الماضي البسيط إلى ماضٍ تام (had won).',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q06',
                6,
                'Choose the correct answer: The students explained that they ____ already finished the charity report.',
                ['have', 'are', 'had', 'will'],
                2,
                'المضارع التام (have already finished) يتحول مع فعل القول الماضي explained إلى ماضٍ تام (had already finished).',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q07',
                7,
                'Choose the correct answer: The leader promised that he ____ delegate the tasks fairly the following day.',
                ['will', 'would', 'can', 'may'],
                1,
                'تعبير the following day أصله tomorrow مع will، وعند التحويل للماضي تتحول will إلى would.',
                'easy'
            ),
            C::mcq(
                'p3en-e12-q08',
                8,
                'Choose the correct answer: Salma said that she ____ organize the meeting easily by herself.',
                ['can', 'may', 'will', 'could'],
                3,
                'مع فعل القول الماضي said يتحول الفعل الناقص can إلى could.',
                'easy'
            ),
            C::mcq(
                'p3en-e12-q09',
                9,
                'Choose the correct answer: Our teacher told us that we ____ respect every teammate\'s opinion.',
                ['had to', 'have to', 'must to', 'has to'],
                0,
                'الفعل الناقص must / have to يتحول في الكلام المنقول مع فعل قول ماضٍ إلى had to + المصدر.',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q10',
                10,
                'Choose the correct answer: Direct: Ali said, "We will meet tomorrow." → Reported: Ali said they would meet ____.',
                ['yesterday', 'the day before', 'the following day', 'that night'],
                2,
                'في الكلام المنقول تتحول كلمة tomorrow إلى the next day أو the following day.',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q11',
                11,
                'Choose the correct answer: Direct: Nada said, "I met the principal yesterday." → Reported: Nada said she had met the principal ____.',
                ['the next day', 'the day before', 'that day', 'now'],
                1,
                'تتحول كلمة yesterday في الكلام غير المباشر إلى the day before أو the previous day.',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q12',
                12,
                'Choose the correct answer: Direct: Omar said, "I love working here." → Reported: Omar said that he loved working ____.',
                ['this', 'now', 'these', 'there'],
                3,
                'يتحول ظرف المكان here إلى there عند النقل إلى الكلام غير المباشر.',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q13',
                13,
                'Choose the correct answer: Youssef always says that teamwork ____ the secret behind every achievement.',
                ['is', 'was', 'had been', 'would be'],
                0,
                'فعل القول says في المضارع، لذلك لا نغيّر زمن الفعل داخل الجملة المنقولة فيبقى مضارعًا بسيطًا (is).',
                'hard'
            ),
            C::mcq(
                'p3en-e12-q14',
                14,
                'Choose the correct answer: Our science teacher said that water ____ at 100 degrees Celsius.',
                ['boiled', 'boils', 'had boiled', 'would boil'],
                1,
                'لأن الجملة تعبّر عن حقيقة علمية ثابتة (غليان الماء عند 100 درجة مئوية)، يبقى الفعل في المضارع البسيط (boils) رغم أن said ماضٍ.',
                'hard'
            ),
            C::mcq(
                'p3en-e12-q15',
                15,
                'Choose the correct answer: The coach told the players ____ together and trust one another.',
                ['working', 'worked', 'to work', 'work'],
                2,
                'الجملة الأمرية المثبتة في الكلام المنقول تتبع القاعدة: told + مفعول + to + المصدر (to work).',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q16',
                16,
                'Choose the correct answer: She advised him ____ up even when the task seemed difficult.',
                ['to not give', 'don\'t give', 'didn\'t give', 'not to give'],
                3,
                'فخ امتحاني شهير: الأمر المنفي يُنقل بصيغة not to + inf. (not to give)، ولا يجوز أبدًا استخدام to not أو don\'t.',
                'hard'
            ),
            C::mcq(
                'p3en-e12-q17',
                17,
                'Choose the correct answer: The museum guide warned the visitors ____ the ancient artifacts.',
                ['not to touch', 'to not touch', 'not touching', 'don\'t touch'],
                0,
                'التحذير المنفي يتبع القاعدة: warned + مفعول + not to + المصدر (warned the visitors not to touch).',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q18',
                18,
                'Choose the correct answer: Direct: Rami said to me, "Please, lend me your notes." → Reported: Rami ____ me to lend him my notes.',
                ['ordered', 'asked', 'said', 'warned'],
                1,
                'لوجود كلمة Please الدالة على الطلب المهذّب، نستخدم فعل التقرير asked + مفعول + to + المصدر ونحذف please.',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q19',
                19,
                'Choose the correct answer: Direct: Laila said, "My group finished our poster." → Reported: Laila said that ____ group had finished ____ poster.',
                ['my / our', 'his / their', 'her / our', 'her / their'],
                3,
                'تتحول صفة الملكية my إلى her (تعود على ليلى)، وتتحول our إلى their (تعود على مجموعتها).',
                'hard'
            ),
            C::mcq(
                'p3en-e12-q20',
                20,
                'Choose the correct answer: The doctor ____ my grandfather to walk for thirty minutes every morning.',
                ['said', 'promised', 'advised', 'complained'],
                2,
                'سياق كلام الطبيب يحمل نصيحة، والفعل الذي يأخذ مفعولًا + to + المصدر بمعنى ينصح هو advised.',
                'hard'
            ),
            C::mcq(
                'p3en-e12-q21',
                21,
                'Choose the correct answer: Direct: Mom said to me, "Don\'t forget to lock the door." → Reported: Mom ____ me to lock the door.',
                ['reminded', 'refused', 'said', 'explained'],
                0,
                'التعبير Don\'t forget to ... يدل على التذكير، لذا يُنقل باستخدام الفعل reminded + مفعول + to + المصدر.',
                'medium'
            ),
            C::mcq(
                'p3en-e12-q22',
                22,
                'Choose the correct answer: Ahmed said just now that he ____ for us at the school gate.',
                ['waited', 'is waiting', 'had waited', 'would wait'],
                1,
                'وجود just now بعد said يعني أن الكلام قيل للتو، فلا نرجع بالزمن للماضي ويبقى مضارعًا مستمرًا (is waiting).',
                'hard'
            ),
            C::mcq(
                'p3en-e12-q23',
                23,
                'Choose the correct answer: Direct: My father said to me, "Never tell lies to your friends." → Reported: My father advised me ____ lies to my friends.',
                ['to never telling', 'didn\'t tell', 'to not tell', 'not to tell'],
                3,
                'الأمر المنفي بـ Never يُحوّل مثل Don\'t إلى not to + المصدر (advised me not to tell).',
                'hard'
            ),
            C::mcq(
                'p3en-e12-q24',
                24,
                'Choose the correct reported sentence for: Hani said to Mona, "I am going to lead the project next week."',
                [
                    'Hani said Mona that he was going to lead the project next week.',
                    'Hani told Mona that I was going to lead the project the following week.',
                    'Hani told Mona that he was going to lead the project the following week.',
                    'Hani told to Mona that he is going to lead the project the following week.',
                ],
                2,
                'التحويل الصحيح يشمل: said to Mona → told Mona، والضمير I → he، و am going → was going، و next week → the following week.',
                'hard'
            ),
            C::tf(
                'p3en-e12-q25',
                25,
                'In Reported Statements, "told" must be followed by an object (e.g., told me), while "said" is not followed directly by an object.',
                true,
                'عبارة صحيحة؛ فالفعل told يتطلب مفعولًا به مباشرًا (told me / told us)، أما said فلا يأخذ مفعولًا مباشرًا (said that).',
                'easy'
            ),
            C::tf(
                'p3en-e12-q26',
                26,
                'The correct word order for a negative reported imperative is "to not + inf.", as in "He told me to not shout."',
                false,
                'عبارة خاطئة؛ الترتيب الصحيح الوحيد في الأمر المنفي هو not to + inf. فتكون الجملة: He told me not to shout.',
                'medium'
            ),
            C::tf(
                'p3en-e12-q27',
                27,
                'When the reporting verb is in the present ("says / tells") or when reporting a scientific fact, we do not change the verb tense to the past.',
                true,
                'عبارة صحيحة؛ من أهم استثناءات الكلام المنقول بقاء الزمن دون تحويل للماضي مع فعل القول المضارع أو الحقائق العلمية.',
                'medium'
            ),
            C::tf(
                'p3en-e12-q28',
                28,
                'When changing direct speech to reported speech, "tomorrow" changes into "the day before".',
                false,
                'عبارة خاطئة؛ كلمة tomorrow تتحول إلى the next day أو the following day، أما the day before فهي تحويل كلمة yesterday.',
                'easy'
            ),
            C::tf(
                'p3en-e12-q29',
                29,
                'When reporting a polite request with "please", we usually use "asked + object + to + inf." and omit the word "please".',
                true,
                'عبارة صحيحة؛ يُنقل الطلب المهذب باستخدام asked + مفعول + to + المصدر مع حذف كلمة please.',
                'medium'
            ),
            C::tf(
                'p3en-e12-q30',
                30,
                'The direct sentence: Ali said to Mona, "Don\'t waste your time" is correctly reported as: "Ali told Mona didn\'t waste her time."',
                false,
                'عبارة خاطئة؛ الأمر المنفي يُنقل باستخدام not to + المصدر، والصحيح: Ali told/advised Mona not to waste her time.',
                'hard'
            ),
        ];

        return C::lessonBundle(
            'p3-t2-en-e12',
            'moe-p3-t2-en-e12',
            'Unit 12: قواعد الكلام المنقول (Reported Statements & Imperatives)',
            'القواعد اللغوية',
            self::UNIT_TITLE,
            'q4KdSFo0mw0',
            43,
            'Mr. Hamza Abd El-Hakeem',
            $contentAr,
            $mindmap,
            $questions
        );
    }
}
