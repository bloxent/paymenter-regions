# Writes lang/<l>/t.php of Regions out of one table, so that no language is ever short of a word.
import os
L = ('en', 'ar', 'de', 'es', 'fr', 'ru', 'zh')
W = {
'menu': ('Country and tax', 'البلد والضريبة', 'Land und Steuer', 'País e impuestos', 'Pays et taxes', 'Страна и налог', '国家和税务'),
'where': ('Where do you live?', 'أين تقيم؟', 'Wo lebst du?', '¿Dónde vives?', 'Où habites-tu ?', 'Где вы живёте?', '您住在哪里？'),
'country': ('Country', 'البلد', 'Land', 'País', 'Pays', 'Страна', '国家/地区'),
'choose': ('Choose your country', 'اختر بلدك', 'Wähle dein Land', 'Elige tu país', 'Choisis ton pays', 'Выберите страну', '选择您的国家/地区'),
'company': ('I buy for a company with a VAT number', 'أشتري لشركة لديها رقم ضريبي أوروبي', 'Ich kaufe für eine Firma mit USt-IdNr.', 'Compro para una empresa con número de IVA', 'J’achète pour une entreprise avec un numéro de TVA', 'Я покупаю для компании с номером НДС ЕС', '我为拥有欧盟增值税号的公司购买'),
'number': ('VAT number', 'الرقم الضريبي', 'USt-IdNr.', 'Número de IVA', 'Numéro de TVA', 'Номер НДС', '增值税号'),
'number_good': ('Valid', 'صالح', 'Gültig', 'Válido', 'Valide', 'Действителен', '有效'),
'number_reverse': ('Valid. Your bills have no tax on them, your company pays it itself.', 'صالح. فواتيرك بلا ضريبة، وتدفعها شركتك بنفسها.', 'Gültig. Deine Rechnungen sind ohne Steuer, deine Firma führt sie selbst ab.', 'Válido. Tus facturas no llevan impuesto, tu empresa lo paga directamente.', 'Valide. Tes factures sont sans taxe, ton entreprise la paie elle-même.', 'Действителен. В счетах нет налога, компания платит его сама.', '有效。您的账单不含税，由贵公司自行缴纳。'),
'number_wait': ('The register of the EU does not answer right now. We ask again by ourselves, and until then your bills have tax on them.', 'سجل الاتحاد الأوروبي لا يجيب الآن. سنسأله مجدداً تلقائياً، وحتى ذلك الحين تتضمن فواتيرك الضريبة.', 'Das Register der EU antwortet gerade nicht. Wir fragen von selbst noch einmal, bis dahin sind deine Rechnungen mit Steuer.', 'El registro de la UE no responde ahora. Volveremos a preguntar automáticamente y, hasta entonces, tus facturas llevan impuesto.', 'Le registre de l’UE ne répond pas pour le moment. Nous redemandons automatiquement, d’ici là tes factures comportent la taxe.', 'Реестр ЕС сейчас не отвечает. Мы спросим ещё раз сами, а пока в счетах есть налог.', '欧盟登记系统暂时没有响应。我们会自动再次查询，在此之前您的账单含税。'),
'number_bad': ('The register of the EU does not know this number.', 'سجل الاتحاد الأوروبي لا يعرف هذا الرقم.', 'Das Register der EU kennt diese Nummer nicht.', 'El registro de la UE no conoce este número.', 'Le registre de l’UE ne connaît pas ce numéro.', 'Реестр ЕС не знает этого номера.', '欧盟登记系统中没有此号码。'),
'number_wrong': ('This does not look like a VAT number of that country.', 'لا يبدو هذا رقماً ضريبياً لذلك البلد.', 'Das sieht nicht nach einer USt-IdNr. dieses Landes aus.', 'Esto no parece un número de IVA de ese país.', 'Cela ne ressemble pas à un numéro de TVA de ce pays.', 'Это не похоже на номер НДС этой страны.', '这不像该国的增值税号。'),
'number_slow': ('Too many tries. Please wait an hour.', 'محاولات كثيرة. يرجى الانتظار ساعة.', 'Zu viele Versuche. Bitte warte eine Stunde.', 'Demasiados intentos. Espera una hora.', 'Trop d’essais. Attends une heure.', 'Слишком много попыток. Подождите час.', '尝试次数过多，请等待一小时。'),
'country_wrong': ('Choose a country from the list.', 'اختر بلداً من القائمة.', 'Wähle ein Land aus der Liste.', 'Elige un país de la lista.', 'Choisis un pays dans la liste.', 'Выберите страну из списка.', '请从列表中选择国家/地区。'),
'country_fixed': ('Your country can only be changed by our team. Write to us.', 'لا يمكن تغيير بلدك إلا عن طريق فريقنا. راسلنا.', 'Dein Land kann nur unser Team ändern. Schreib uns.', 'Solo nuestro equipo puede cambiar tu país. Escríbenos.', 'Seule notre équipe peut changer ton pays. Écris-nous.', 'Изменить страну может только наша команда. Напишите нам.', '只有我们的团队可以更改您的国家/地区，请联系我们。'),
'keep': ('Save', 'حفظ', 'Speichern', 'Guardar', 'Enregistrer', 'Сохранить', '保存'),
'kept': ('Saved.', 'تم الحفظ.', 'Gespeichert.', 'Guardado.', 'Enregistré.', 'Сохранено.', '已保存。'),
'before': ('Before you buy', 'قبل الشراء', 'Bevor du kaufst', 'Antes de comprar', 'Avant d’acheter', 'Перед покупкой', '购买之前'),
'read': ('Read it', 'اقرأه', 'Lesen', 'Leer', 'Lire', 'Прочитать', '阅读'),
'tick': ('Please tick what is under “Before you buy” first.', 'يرجى أولاً الموافقة على ما تحت «قبل الشراء».', 'Bitte hake zuerst an, was unter „Bevor du kaufst“ steht.', 'Marca primero lo que aparece en «Antes de comprar».', 'Coche d’abord ce qui se trouve sous « Avant d’acheter ».', 'Сначала отметьте пункты в разделе «Перед покупкой».', '请先勾选“购买之前”下的内容。'),
'need': ('Please choose your country in the cart first.', 'يرجى أولاً اختيار بلدك في السلة.', 'Bitte wähle zuerst im Warenkorb dein Land.', 'Elige primero tu país en el carrito.', 'Choisis d’abord ton pays dans le panier.', 'Сначала выберите страну в корзине.', '请先在购物车中选择您的国家/地区。'),
'closed': ('We do not sell to :country at the moment.', 'لا نبيع حالياً إلى :country.', 'Nach :country verkaufen wir zurzeit nicht.', 'De momento no vendemos a :country.', 'Nous ne vendons pas vers :country pour le moment.', 'Сейчас мы не продаём в эту страну: :country.', '我们目前不向 :country 销售。'),
'without': (':product is not sold in :country.', ':product غير متوفر للبيع في :country.', ':product verkaufen wir in :country nicht.', ':product no se vende en :country.', ':product n’est pas vendu dans ce pays : :country.', ':product не продаётся в этой стране: :country.', ':product 不在 :country 销售。'),
'there': ('your country', 'بلدك', 'dein Land', 'tu país', 'ton pays', 'ваша страна', '您所在的国家/地区'),
'again': ('Our words have changed', 'تغيّرت شروطنا', 'Unsere Texte haben sich geändert', 'Nuestros textos han cambiado', 'Nos textes ont changé', 'Наши условия изменились', '我们的条款已更新'),
'again_more': ('Please read them and tell us that you agree.', 'يرجى قراءتها وإبلاغنا بموافقتك.', 'Bitte lies sie und sag uns, dass du einverstanden bist.', 'Léelos y dinos que estás de acuerdo.', 'Lis-les et dis-nous que tu es d’accord.', 'Прочитайте их и подтвердите согласие.', '请阅读并告诉我们您同意。'),
'agree': ('I agree', 'أوافق', 'Einverstanden', 'Estoy de acuerdo', 'Je suis d’accord', 'Согласен', '我同意'),
'agreed': ('Thank you.', 'شكراً لك.', 'Danke.', 'Gracias.', 'Merci.', 'Спасибо.', '谢谢。'),
'since': ('In force since :day', 'سارٍ منذ :day', 'Gültig seit :day', 'En vigor desde el :day', 'En vigueur depuis le :day', 'Действует с :day', '自 :day 起生效'),
'area': ('State or province', 'الولاية أو المقاطعة', 'Bundesstaat oder Provinz', 'Estado o provincia', 'État ou province', 'Штат или провинция', '州或省'),
'choose_area': ('Choose your state', 'اختر ولايتك', 'Wähle deinen Bundesstaat', 'Elige tu estado', 'Choisis ton État', 'Выберите свой штат', '选择您所在的州'),
'need_area': ('Please say which state or province you live in, so that the tax is right.', 'يرجى تحديد الولاية أو المقاطعة التي تقيم فيها لتكون الضريبة صحيحة.', 'Bitte sag uns, in welchem Bundesstaat oder welcher Provinz du lebst, damit die Steuer stimmt.', 'Dinos en qué estado o provincia vives para que el impuesto sea correcto.', 'Indique ton État ou ta province pour que la taxe soit juste.', 'Укажите штат или провинцию, чтобы налог был верным.', '请选择您所在的州或省，以便正确计算税款。'),
'free': ('You buy without tax.', 'تشتري بلا ضريبة.', 'Du kaufst ohne Steuer.', 'Compras sin impuestos.', 'Tu achètes sans taxe.', 'Вы покупаете без налога.', '您购买时免税。'),
'free_until': ('You buy without tax until :day.', 'تشتري بلا ضريبة حتى :day.', 'Du kaufst bis :day ohne Steuer.', 'Compras sin impuestos hasta el :day.', 'Tu achètes sans taxe jusqu’au :day.', 'Вы покупаете без налога до :day.', '您在 :day 之前购买免税。'),
}
here = os.path.dirname(os.path.abspath(__file__)) + '/BloxentRegions/lang/'
for at, l in enumerate(L):
    os.makedirs(here + l, exist_ok=True)
    lines = [f"    '{key}' => '{said[at]}'," for key, said in W.items() if len(said) == 7 and "'" not in said[at]]
    assert len(lines) == len(W), (l, [k for k, s in W.items() if len(s) != 7 or "'" in s[at]])
    open(here + l + '/t.php', 'w', encoding='utf8', newline='\n').write("<?php\n\nreturn [\n" + '\n'.join(lines) + "\n];\n")
print(len(W), 'words')
