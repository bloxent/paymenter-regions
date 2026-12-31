# Regions for Paymenter

The right money, language, tax and terms for the country somebody lives in. By Bloxent, part of Zrzur.

<!-- cover -->
![Regions for Paymenter: money, tax and papers for each country](art/cover.png)
<!-- /cover -->

- **Regions.** Countries of your choice with their own money and language. Some products not sold there, or nothing at all.
- **Tax rates.** The normal rate of all 27 countries of the EU with one button, each its own or yours for all of them.
- **Companies.** A VAT number is checked at the register of the EU (VIES) at once and again every month. Whoever has a valid one in another country of the EU than you pays no tax to you, and the bill says why. When the register does not answer, there is tax on the bill until it does.
- **Terms.** Any number of papers to tick before buying, for all products or only some. Every version stays, so you can show what somebody agreed to, when, and with which order. When the words change, customers can be asked again.
- **Taxes by country**, for each quarter, with a file for your tax adviser. Companies stand in a list of their own, by number.
- **Prices in another money** for all plans in one go, with an ending like .99.
- Seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### Country and tax

People say where they live, companies give their number.

![The page Country and tax](art/page.webp)

### Regions

Other money, another language, other products, or not served at all.

![The list of regions](art/regions.webp)

### Papers people agree to

Each version is kept, and with every yes the exact words.

![The list of papers](art/papers.webp)

### Companies with a checked number

The proof of the EU is kept beside it.

![The list of companies](art/companies.webp)

### Taxes by country

What came in from each country in a quarter.

![The page Taxes by country](art/taxes.webp)

### In Arabic and on a phone

<img src="art/arabic.webp" width="66%" alt="The same page in Arabic, from right to left"> <img src="art/phone.webp" width="26%" alt="The same page on a phone">

<!-- /pictures -->

## Put it in

<!-- way -->
The short way is one press on our page [Bloxent](https://github.com/bloxent/paymenter-bloxent), or `blx shop install regions` on the command line. By hand:
<!-- /way -->

1. Upload the file under *Extensions*, or unpack it into `extensions/Others/BloxentRegions`.
2. Turn on **Regions** and say where your company is.
3. Turn on taxes in the settings of Paymenter, then press *Write the rates of the EU* in the admin menu under *Regions, Taxes by country*, and look the rates over.
4. Write your papers and make your regions. Without a region it is the same everywhere.

Tried with Paymenter 1.6.3.

## Good to know

- This is a tool, not advice. Which rate is right for you, and what your terms must say, tells you somebody who knows the law of your country.
- The rates are those europa.eu gave on 13 July 2026. They change now and then: look at them before you use them.
- If your prices have the tax in them, a company without tax pays the same as everybody else, and all of it is yours. If you want them to pay less, let Paymenter add the tax on top of the price.
- The country is what people say. Behind Cloudflare the country they were seen from is kept beside it: put `CF-IPCountry` into the settings. Do that only if Cloudflare is really in front of your shop, or people can send you any country they like.
- Nobody is moved into a money in which you have no prices. The list of regions tells you how many are missing.
- To check a number, the country, the number and your own number are sent to the European Commission. Nothing else leaves your shop.
- When Bloxent Guard is there too, a company goes into the file of a customer and is deleted with the account.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
