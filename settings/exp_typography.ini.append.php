<?php /* #?ini charset="utf-8"?

# exp_typography settings. Override in settings/override/exp_typography.ini.append.php or per siteaccess.

[Conversion]
# Attributes the workflow event and the command line converter work on, as class/attribute.
# "*" or "any" stands for any class or any attribute: article/*, any/title. In this file write "any" before a
# slash, never a star, because a star and a slash together end the PHP comment that wraps this file. A workflow
# event may carry its own list, which then replaces this one for that event.
Attributes[]
Attributes[]=article/title
Attributes[]=article/short_title
Attributes[]=article/intro
Attributes[]=article/body
Attributes[]=folder/short_description
Attributes[]=folder/description
Attributes[]=blog_post/title
Attributes[]=blog_post/body

# Datatypes that are ever converted. Only these three are supported; remove one to switch it off.
Datatypes[]
Datatypes[]=ezstring
Datatypes[]=eztext
Datatypes[]=ezxmltext

# Rules, all profiles (a [Profile_<name>] group may switch a rule for one language):
# Quotes:   straight " and ' to the language's quotes, apostrophes ( don't, '90s, rock 'n' roll )
# Dashes:   --- to an em dash, -- to an en dash, a spaced hyphen between words to a spaced en dash
#           (--options, <!-- and --> and longer runs stay)
# Ellipsis: exactly three dots to an ellipsis character
# Primes:   a straight quote after a number to a prime: 6' and 12" become 6′ and 12″ (when no quote is open)
Quotes=enabled
Dashes=enabled
Ellipsis=enabled
Primes=enabled

[XmlSettings]
# Rich text (ezxmltext): literal, embed and embed-inline are never entered, and neither is any custom tag,
# because a custom tag may hold code or data. List the custom tags whose content is prose here:
ConvertCustomTags[]
#ConvertCustomTags[]=quote
#ConvertCustomTags[]=factbox
# More element names that are never entered (added to the built-in list)
ProtectedElements[]

[LanguageSettings]
# Content language (or locale) to profile. Without an entry the language part decides: eng -> en, ger -> de,
# fre -> fr, pol -> pl, dut -> nl, esl/spa -> es, por -> pt, por-PT -> pt-pt.
LocaleMap[]
#LocaleMap[eng-CH]=de
#LocaleMap[ger-CH]=de-ch
# Profile for languages that match nothing
DefaultProfile=en

[OperatorSettings]
# disabled: the "typography" operator returns its input unchanged (the templates may keep using it)
Enabled=enabled

# Profiles. Built-in values (en, de, fr, pl, nl, es, pt, pt-pt) can be changed here, and new profiles added (a
# name in LocaleMap with its own group). Characters may be written as U+XXXX; "none" means empty.
# DoubleOpen, DoubleClose, SingleOpen, SingleClose  the quote pairs: straight " becomes the double pair,
#                                                    straight ' the single pair
# Apostrophe        the apostrophe (default U+2019)
# InnerSpace        inserted inside the quotes (French: U+202F narrow no-break space)
# PunctuationSpace  replaces an ordinary space before ; : ! ? and inside guillemets (French: U+202F)
# Quotes, Dashes, Ellipsis, Primes   enabled/disabled for this profile only

#[Profile_fr]
#InnerSpace=U+00A0
#PunctuationSpace=U+00A0

# Swiss German uses guillemets, without spaces
[Profile_de-ch]
DoubleOpen=U+00AB
DoubleClose=U+00BB
SingleOpen=U+2039
SingleClose=U+203A
Apostrophe=U+2019
InnerSpace=none
PunctuationSpace=none

*/ ?>
