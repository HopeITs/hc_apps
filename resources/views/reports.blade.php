<x-page :title="__('التقارير')" page="reports" :data="$data">
<div class="head"><div><h1>{{ __('بناء تقرير') }}</h1><p>{{ __('غيّر الكلمات الحمراء، والرسم يتغيّر معها.') }}</p></div></div>
<div class="maker"><div><div id="sent"></div><div id="kinds" role="group" aria-label="{{ __('شكل الرسم') }}"></div><label for="rn">{{ __('عنوان التقرير') }}</label><input id="rn" autocomplete="off" maxlength="90"><button class="btn" id="save" type="button">{{ __('أضف إلى لوحتي') }}</button></div><div class="pv"><div id="preview"></div><p class="note" id="rsrc"></p></div></div>
<section class="gal"><div class="sh"><h2>{{ __('أو ابدأ من سؤال') }}</h2><div class="seg" role="group" aria-label="{{ __('الموضوع') }}"><button data-ig="0">{{ __('المال') }}</button><button data-ig="1">{{ __('المشاريع') }}</button><button data-ig="2">{{ __('المتابعة') }}</button><button data-ig="3">Study Zone</button></div></div><ul id="ideas"></ul></section>
<section class="gal"><h2>{{ __('أسئلة تجمع أكثر من برنامج') }}</h2><p class="note">{{ __('مجاميع من مقارنة النسخ، بلا أسماء.') }}</p><div class="xs">
 <article class="x wide"><h3>{{ __('من الإغاثة إلى الاكتفاء') }}</h3><div class="plot" id="x-journey"></div><p id="x-journey-say"></p><p class="note">{{ __('الربط برقم الدفتر أو الرقم الوطني. الرقم لا يثبت وحده أن المشروع هو السبب.') }}</p></article>
 <article class="x wide"><h3>{{ __('أي مهنة نموّل؟') }}</h3><div class="plot c-scroll"><div id="x-jobs" style="min-width:600px"></div></div><p id="x-jobs-say" aria-live="polite"></p><p class="note">{{ __('كل دائرة مهنة، وحجمها عدد مشاريعها. اضغط على أي دائرة. المهن التي لها أقل من 20 مشروعاً لا تظهر.') }}</p></article>
 <article class="x"><h3>{{ __('من يقدر على العمل، ومن يحتاج دعماً دائماً؟') }}</h3><div class="plot" id="x-work"></div><p class="note">{{ __('عائلات قوائم الإغاثة في :year. العائلة التي بلا أحد بعمر العمل لا نقيسها بهدف الاكتفاء.', ['year' => $year->now()]) }}</p></article>
 <article class="x"><h3>{{ __('من الإغاثة إلى برامج أولادها') }}</h3><div class="plot" id="x-kids"></div><p class="note">{{ __('أفراد عائلات قوائم :year. أكثر الشباب بلا رقم وطني بالإغاثة، فلا نعرف من وصل منهم. جامعة الأطفال وDISC وLEAP تُضاف عند جاهزية أنظمتها.', ['year' => $year->now()]) }}</p></article>
 <article class="x wide"><h3>{{ __('من يستفيد من أكثر من برنامج؟') }}</h3><div class="plot" id="x-both"></div><p id="x-both-say"></p></article>
</div></section>
<section class="gal"><h2>{{ __('تنتظر بيانات غير موجودة بعد') }}</h2><ul id="future">
@foreach ([['التعهد والمستلم والمصروف', 'لكل اتفاقية تمويل: كم وُعدنا، وكم وصل، وكم صُرف.', 'يحتاج مجاميع الاتفاقيات من النظام المالي.'], ['متى ينتهي كل تمويل؟', 'التمويلات التي تنتهي خلال 6 أشهر ولا بديل لها.', 'يحتاج تواريخ الاتفاقيات من النظام المالي.'], ['كلفة زيارة الطالب', 'مصاريف كل مركز مقسومة على زياراته.', 'يحتاج إدخال فواتير ومصاريف Study Zone.']] as [$q, $what, $need])
 <li style="display:block"><h3>{{ __($q) }}</h3><p>{{ __($what) }}</p><p class="note">{{ __($need) }}</p></li>
@endforeach
</ul></section>
</x-page>
