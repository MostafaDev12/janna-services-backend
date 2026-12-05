@php
    $isRtl     = app()->getLocale() === 'ar';
    $otherLang = $isRtl ? 'en' : 'ar';
    $toggleUrl = request()->fullUrlWithQuery(['lang' => $otherLang]);
    $toggleLbl = $isRtl ? 'English' : 'العربية';
    $title     = $isRtl ? 'سياسة الخصوصية — جنّة للخدمات' : 'Privacy Policy — Janna Services';
    $metaDesc  = $isRtl
        ? 'سياسة الخصوصية لتطبيق جنّة للخدمات — دليل خدمات مجتمعي.'
        : 'Privacy Policy for the Janna Services mobile application — a community services directory.';
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="index, follow">
    <title>{{ $title }}</title>
    <meta name="description" content="{{ $metaDesc }}">
    @if ($isRtl)
        <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    @endif
    <style>
        :root {
            --brand-primary: #0F4C45;
            --brand-secondary: #F2A11F;
            --text: #1f2937;
            --muted: #6b7280;
            --bg: #f7f8fa;
            --card: #ffffff;
            --border: #e5e7eb;
        }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            font-family: {{ $isRtl ? "'Cairo'," : '' }} system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: var(--text);
            background: var(--bg);
            line-height: 1.75;
            -webkit-font-smoothing: antialiased;
        }
        .legal-header {
            background: linear-gradient(135deg, var(--brand-primary), #1a6b62);
            color: #fff;
            padding: 2.25rem 1rem;
            text-align: center;
            position: relative;
        }
        .legal-header h1 {
            margin: 0 0 .35rem;
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -.01em;
        }
        .legal-header .brand { font-weight: 600; opacity: .95; }
        .legal-header .updated {
            margin-top: .35rem;
            font-size: .9rem;
            opacity: .9;
        }
        .lang-toggle {
            position: absolute;
            top: 1rem;
            {{ $isRtl ? 'left' : 'right' }}: 1rem;
            background: rgba(255,255,255,.18);
            color: #fff;
            border: 1px solid rgba(255,255,255,.4);
            padding: .35rem .85rem;
            border-radius: 999px;
            font-size: .85rem;
            font-weight: 600;
            text-decoration: none;
            backdrop-filter: blur(4px);
            transition: background .15s;
        }
        .lang-toggle:hover { background: rgba(255,255,255,.3); }
        .legal-wrap {
            max-width: 820px;
            margin: -1.25rem auto 2.5rem;
            padding: 0 1rem;
        }
        .legal-card {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 1.75rem 1.5rem;
            box-shadow: 0 4px 18px rgba(0,0,0,.04);
        }
        .legal-card h2 {
            color: var(--brand-primary);
            font-size: 1.2rem;
            margin: 1.75rem 0 .55rem;
            font-weight: 700;
            border-bottom: 1px solid var(--border);
            padding-bottom: .4rem;
        }
        .legal-card h2:first-of-type { margin-top: .25rem; }
        .legal-card p, .legal-card li { font-size: 1rem; }
        .legal-card ul {
            padding-{{ $isRtl ? 'right' : 'left' }}: 1.25rem;
            padding-{{ $isRtl ? 'left' : 'right' }}: 0;
            margin: .5rem 0 1rem;
        }
        .legal-card li { margin-bottom: .35rem; }
        .legal-card a {
            color: var(--brand-primary);
            text-decoration: none;
            border-bottom: 1px solid rgba(15,76,69,.3);
        }
        .legal-card a:hover { border-bottom-color: var(--brand-primary); }
        .legal-intro {
            background: rgba(15,76,69,.06);
            border-{{ $isRtl ? 'right' : 'left' }}: 4px solid var(--brand-primary);
            padding: .9rem 1rem;
            border-radius: 8px;
            margin-bottom: 1.25rem;
        }
        .legal-footer {
            text-align: center;
            color: var(--muted);
            font-size: .85rem;
            padding: 1.25rem 1rem 2rem;
        }
        .legal-footer a { color: var(--muted); text-decoration: none; }
        .legal-footer a:hover { color: var(--brand-primary); }
        @media (max-width: 540px) {
            .legal-header { padding: 1.75rem 1rem 2rem; }
            .legal-header h1 { font-size: 1.5rem; }
            .legal-card { padding: 1.25rem 1rem; border-radius: 12px; }
            .legal-card h2 { font-size: 1.05rem; }
            .legal-card p, .legal-card li { font-size: .96rem; }
            .lang-toggle { top: .6rem; padding: .25rem .7rem; font-size: .78rem; }
        }
    </style>
</head>
<body>
    <header class="legal-header">
        <a href="{{ $toggleUrl }}" class="lang-toggle" rel="alternate" hreflang="{{ $otherLang }}">{{ $toggleLbl }}</a>
        <h1>{{ $isRtl ? 'سياسة الخصوصية' : 'Privacy Policy' }}</h1>
        <div class="brand">{{ $isRtl ? 'جنّة للخدمات' : 'Janna Services' }}</div>
        <div class="updated">{{ $isRtl ? 'آخر تحديث: 5 ديسمبر 2026' : 'Last updated: December 5, 2026' }}</div>
    </header>

    <main class="legal-wrap">
        <article class="legal-card">
            @if ($isRtl)
                <div class="legal-intro">
                    <strong>جنّة للخدمات</strong> (ويظهر على Google Play باسم "Janna October Services") ("نحن" أو "التطبيق") هو دليل خدمات مجتمعي يساعدك على اكتشاف مزودي الخدمات والأقسام والأرقام المهمة، ويتوفر كتطبيق أندرويد وكموقع إلكتروني على <strong>janna.af-devops.xyz</strong>. توضح هذه السياسة بدقة ما يجمعه التطبيق والموقع فعلًا، وكيف نستخدمه، وما هو متاح لك.
                </div>

                <h2>1. ملخص سريع</h2>
                <ul>
                    <li>لا يتطلب التطبيق حسابًا أو تسجيلًا، ولا يطلب اسمك أو رقم هاتفك أو بريدك الإلكتروني أو موقعك الدقيق.</li>
                    <li>لا يحتوي التطبيق على إعلانات، ولا على أدوات تحليلات أو إبلاغ عن الأعطال.</li>
                    <li>اللغة التي تختارها وقائمة مفضلتك تُحفظ على جهازك فقط ولا تُرسل إلينا.</li>
                    <li>يستقبل خادمنا بيانات الطلبات المعتادة (مثل عنوان IP ووقت الطلب والعنوان المطلوب، وقد يتضمن كلمات البحث).</li>
                    <li>نموذج "تواصل معنا" في الموقع الإلكتروني يحفظ ما تكتبه فيه.</li>
                </ul>

                <h2>2. المعلومات التي يعالجها التطبيق</h2>
                <ul>
                    <li><strong>طلبات الخادم</strong> — عند فتح القوائم أو تفاصيل مزود الخدمة أو الصور أو عند البحث، يرسل التطبيق طلبًا إلى خادمنا يتضمن لغة التطبيق (عربي/إنجليزي) ورقم الصفحة وأي كلمات بحث تكتبها. تسجّل سجلات الخادم المعتادة عنوان IP ووقت الطلب والعنوان المطلوب (بما فيه كلمات البحث) ونوع التطبيق/المتصفح، لأغراض الأمان واكتشاف الأعطال وتشغيل الخدمة. لا نستخدم هذه السجلات لتحديد هويتك أو لبناء ملف عنك.</li>
                    <li><strong>بيانات محفوظة على جهازك فقط</strong> — اللغة المختارة، وقائمة المفضلة، وصور مخزنة مؤقتًا لتسريع العرض. لا تُرسل إلينا، وتُحذف بمسح بيانات التطبيق أو إلغاء تثبيته.</li>
                    <li><strong>الأذونات</strong> — يطلب التطبيق إذن الوصول إلى الإنترنت فقط.</li>
                    <li><strong>أزرار الاتصال وواتساب والموقع والمنيو</strong> — الضغط عليها يفتح تطبيق الهاتف أو واتساب أو الخرائط أو المتصفح على جهازك. لا يصلنا شيء عن هذه الإجراءات ولا نسجلها، ولا نرى محتوى المكالمات أو الرسائل.</li>
                </ul>

                <h2>3. الموقع الإلكتروني</h2>
                <ul>
                    <li><strong>ملفات تعريف الارتباط (Cookies)</strong> — يستخدم الموقع ملف جلسة (لتذكر لغتك وتشغيل الموقع) وملف أمان لحماية النماذج من الاختراق. لا نستخدم ملفات تعريف ارتباط للإعلانات أو التتبع.</li>
                    <li><strong>نموذج تواصل معنا</strong> — إذا أرسلت رسالة نحفظ ما تكتبه (الاسم ووسيلة التواصل وكلاهما اختياري، والعنوان ونص الرسالة) في قاعدة بياناتنا ليطّلع عليها مسؤولو الموقع للرد عليك. يمكنك طلب حذف رسالتك عبر البريد الإلكتروني أدناه.</li>
                    <li><strong>موارد من أطراف خارجية</strong> — تحمّل صفحات الموقع الخطوط وملفات التنسيق والأيقونات من شبكات توصيل عامة (Google Fonts وjsDelivr)، لذلك قد تتلقى هذه الجهات عنوان IP ومعلومات المتصفح عند تحميل الصفحة وفق سياساتها الخاصة.</li>
                </ul>

                <h2>4. كيف نستخدم المعلومات</h2>
                <ul>
                    <li>تشغيل التطبيق والموقع وصيانتهما وتأمينهما.</li>
                    <li>اكتشاف الأخطاء والمشكلات التقنية وإساءة الاستخدام وإصلاحها.</li>
                    <li>الرد على رسائلك عبر نموذج التواصل أو البريد الإلكتروني.</li>
                    <li>الامتثال للقوانين المعمول بها.</li>
                </ul>

                <h2>5. مزودو الخدمات الخارجيون</h2>
                <p>يعرض التطبيق مزودي خدمات مستقلين لتسهيل وصولك إليهم، وبيانات النشاط التجاري المعروضة (الاسم والعنوان والهاتف) هي بيانات تجارية للعرض العام. <strong>نحن لا نقدم</strong> الخدمات المدرجة بأنفسنا. عند تواصلك مع أي مزود عبر الهاتف أو واتساب أو الموقع أو أي رابط خارجي فإنك تتعامل مباشرة مع ذلك الطرف، وتخضع معلوماتك لسياساته وليس لهذه السياسة. ولسنا مسؤولين عن سلوكه أو أسعاره أو جودة خدماته أو ممارسات الخصوصية لديه.</p>

                <h2>6. الروابط الخارجية والمنيو الإلكتروني</h2>
                <p>قد يتضمن التطبيق والموقع روابط لمواقع أو منصات خارجية، ومنها رابط "عرض المنيو الإلكتروني" الذي يضيفه بعض مزودي الخدمة ويفتح موقعًا خارجيًا في المتصفح. بمجرد مغادرتك لتطبيقنا أو موقعنا عبر أي رابط خارجي لا تسري هذه السياسة، ونوصي بمراجعة سياسة الخصوصية في الجهة التي تفتحها.</p>

                <h2>7. مشاركة البيانات</h2>
                <p>لا نبيع معلوماتك الشخصية ولا نؤجرها ولا نتاجر بها، ولا نشاركها لأغراض إعلانية. قد تعالج شركة الاستضافة بيانات الخادم نيابةً عنا لتشغيل الخدمة، وقد نكشف عن معلومات محدودة عندما يقتضي القانون أو أمر قضائي ذلك، أو عند الضرورة لحماية حقوق المستخدمين والجمهور وسلامتهم.</p>

                <h2>8. أمان البيانات</h2>
                <p>تنتقل البيانات بين التطبيق وخادمنا عبر اتصال مشفّر (HTTPS)، وطلبات HTTP العادية تُحوَّل تلقائيًا إلى HTTPS. ومع ذلك فلا توجد طريقة نقل أو تخزين آمنة بنسبة 100%، ولا يمكننا ضمان الأمان المطلق.</p>

                <h2>9. الاحتفاظ بالبيانات</h2>
                <p>تُستخدم سجلات الخادم للأمان واكتشاف الأعطال فقط، ولا نحدد حاليًا مدة احتفاظ ثابتة لها؛ تُؤرشف سجلات الوصول شهريًا على الخادم، ويُحذف ما لم تعد هناك حاجة إليه. للاستفسار أو لطلب حذف بياناتك تواصل معنا. تُحفظ رسائل نموذج التواصل إلى أن يتم الرد عليها وانتفاء الحاجة إليها أو إلى أن تطلب حذفها. بيانات المفضلة والتفضيلات لا نملكها لأنها على جهازك.</p>

                <h2>10. خصوصية الأطفال</h2>
                <p>جنّة للخدمات دليل للجمهور العام و<strong>ليس موجهًا للأطفال دون سن 13 عامًا</strong> (أو السن الأدنى المعادل في بلدك). ولا نجمع عن قصد معلومات شخصية من الأطفال. إذا اعتقدت أن طفلًا أرسل بيانات شخصية عبر نموذج التواصل فراسلنا لإزالتها.</p>

                <h2>11. حقوقك</h2>
                <p>بحسب بلدك، قد يحق لك طلب الاطلاع على بياناتك الشخصية أو تصحيحها أو حذفها أو تقييد معالجتها. يمكنك مراسلتنا على العنوان أدناه، وسنرد خلال مدة معقولة ووفقًا للقانون المعمول به. يمكنك أيضًا حذف بيانات المفضلة واللغة بمسح بيانات التطبيق من إعدادات جهازك.</p>

                <h2>12. المستخدمون الدوليون</h2>
                <p>إذا استخدمت التطبيق من خارج البلد الذي يعمل منه الخادم، فإنك تدرك أن معلوماتك قد تُنقل وتُعالج في ولاية قضائية أخرى ذات قوانين مختلفة لحماية البيانات.</p>

                <h2>13. التغييرات على هذه السياسة</h2>
                <p>قد نحدّث هذه السياسة لتعكس التغييرات في التطبيق أو الموقع أو القوانين. يوضح تاريخ "آخر تحديث" في الأعلى أحدث مراجعة، ويُعد استمرارك في الاستخدام بعد التحديث قبولًا للسياسة المعدلة.</p>

                <h2>14. تواصل معنا</h2>
                <p>لأي أسئلة أو طلبات تخص هذه السياسة أو بياناتك:</p>
                <ul>
                    <li>البريد الإلكتروني: <a href="mailto:mostafa@vowalaa.com">mostafa@vowalaa.com</a></li>
                 </ul>
            @else
                <div class="legal-intro">
                    <strong>Janna Services</strong> (listed on Google Play as "Janna October Services") ("we", "our", or "the App") is a community services directory that helps you discover service providers, categories and important numbers. It is available as an Android app and as a website at <strong>janna.af-devops.xyz</strong>. This policy describes exactly what the App and the website actually collect, how it is used, and the choices you have.
                </div>

                <h2>1. Summary</h2>
                <ul>
                    <li>The App needs no account or sign-up and does not ask for your name, phone number, email address or precise location.</li>
                    <li>The App contains no advertising and no analytics or crash-reporting tools.</li>
                    <li>Your language choice and your favorites are stored on your device only and are never sent to us.</li>
                    <li>Our server receives ordinary request data (such as IP address, time and the requested address, which can include search words).</li>
                    <li>The website's contact form stores what you type into it.</li>
                </ul>

                <h2>2. What the App Processes</h2>
                <ul>
                    <li><strong>Requests to our server</strong> — when you open lists, provider details or images, or search, the App sends a request to our server that includes the app language (Arabic/English), a page number and any search words you type. Standard server logs record the IP address, date and time, requested address (including search words) and the app/browser type, for security, troubleshooting and running the service. We do not use these logs to identify you or to build a profile of you.</li>
                    <li><strong>Stored on your device only</strong> — your selected language, your favorites list, and cached images that make screens load faster. These are not sent to us and are removed when you clear the App's data or uninstall it.</li>
                    <li><strong>Permissions</strong> — the App requests internet access only.</li>
                    <li><strong>Call, WhatsApp, location and menu buttons</strong> — tapping them opens your phone app, WhatsApp, maps or browser on your device. We receive no information about these actions, we do not log them, and we cannot see the content of calls or messages.</li>
                </ul>

                <h2>3. The Website</h2>
                <ul>
                    <li><strong>Cookies</strong> — the website uses a session cookie (to remember your language and operate the site) and a security cookie that protects forms against forgery. We do not use advertising or tracking cookies.</li>
                    <li><strong>Contact form</strong> — if you send a message, we store what you enter (name and contact detail, both optional, plus the subject and message) in our database so site administrators can read and reply to it. You can ask us to delete your message using the email address below.</li>
                    <li><strong>Third-party resources</strong> — website pages load fonts, style sheets and icons from public content delivery networks (Google Fonts and jsDelivr), so those providers may receive your IP address and browser details when a page loads, under their own policies.</li>
                </ul>

                <h2>4. How We Use Information</h2>
                <ul>
                    <li>To operate, maintain and secure the App and website.</li>
                    <li>To detect and fix bugs, technical problems and misuse.</li>
                    <li>To reply to your messages sent through the contact form or by email.</li>
                    <li>To comply with applicable law.</li>
                </ul>

                <h2>5. Third-Party Service Providers</h2>
                <p>The App lists independent third-party service providers for your convenience. The business details shown (name, address, phone) are business information published for the public. We <strong>do not</strong> provide the listed services ourselves. When you contact a provider by phone, WhatsApp, website or any other external link, you are dealing directly with that third party, and their policies — not this one — govern your information. We are not responsible for their conduct, prices, quality or privacy practices.</p>

                <h2>6. External Links and Online Menus</h2>
                <p>The App and website may contain links to external websites or platforms, including the "View Online Menu" link that some providers add, which opens an external site in your browser. Once you leave our App or website through an external link, this policy no longer applies, and we encourage you to review the privacy notice of the site you open.</p>

                <h2>7. Data Sharing</h2>
                <p>We do not sell, rent or trade your personal information, and we do not share it for advertising. Our hosting provider processes server data on our behalf to run the service. We may disclose limited information where required by law or a valid court or government order, or where necessary to protect the rights and safety of users and the public.</p>

                <h2>8. Data Security</h2>
                <p>Data travels between the App and our server over an encrypted HTTPS connection, and plain HTTP requests are automatically redirected to HTTPS. However, no method of transmission or storage is completely secure, and we cannot guarantee absolute security.</p>

                <h2>9. Data Retention</h2>
                <p>Server logs are used only for security and troubleshooting. We do not currently set a fixed retention period for them: access logs are archived monthly on the server, and logs that are no longer needed are deleted. Contact us with any question or to ask for your data to be deleted. Contact-form messages are kept until they have been answered and are no longer needed, or until you ask us to delete them. Favorites and preferences are on your device, so we do not hold them.</p>

                <h2>10. Children's Privacy</h2>
                <p>Janna Services is a general-audience directory and is <strong>not directed to children under 13</strong> (or the equivalent minimum age in your country). We do not knowingly collect personal information from children. If you believe a child has submitted personal data through the contact form, please contact us so we can remove it.</p>

                <h2>11. Your Rights</h2>
                <p>Depending on where you live, you may have the right to ask for access to, correction of, deletion of, or restriction of the processing of your personal information. Contact us at the address below and we will respond within a reasonable time and in line with applicable law. You can also delete your favorites and language setting at any time by clearing the App's data in your device settings.</p>

                <h2>12. International Users</h2>
                <p>If you use the App from outside the country where our server operates, you understand that your information may be transferred to, stored and processed in another jurisdiction with different data-protection laws.</p>

                <h2>13. Changes to This Policy</h2>
                <p>We may update this policy to reflect changes to the App, the website or applicable law. The "Last updated" date above always shows the latest revision, and continued use after an update means you accept the revised policy.</p>

                <h2>14. Contact Us</h2>
                <p>For any questions, requests or concerns about this policy or your data:</p>
                <ul>
                    <li>Email: <a href="mailto:mostafa@vowalaa.com">mostafa@vowalaa.com</a></li>
                 </ul>
            @endif
        </article>

        <div class="legal-footer">
            &copy; {{ date('Y') }} {{ $isRtl ? 'جنّة للخدمات. جميع الحقوق محفوظة.' : 'Janna Services. All rights reserved.' }} &middot;
            <a href="{{ route('legal.terms') }}{{ $isRtl ? '?lang=ar' : '' }}">{{ $isRtl ? 'الشروط والأحكام' : 'Terms &amp; Conditions' }}</a>
        </div>
    </main>
</body>
</html>
