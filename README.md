# Regions for Paymenter

The right money, language, tax and terms for the country somebody lives in. By Bloxent, part of Zrzur.

<!-- cover -->
![Regions for Paymenter: money, tax and papers for each country](art/cover.png)
<!-- /cover -->

- **Regions.** Countries of your choice with their own money and language. Some products not sold there, or nothing at all.
- **Tax rates.** The normal rate of all 27 countries of the EU with one button, each its own or yours for all of them.
- **Taxes outside the EU.** The normal rate of 50 more countries, for those you choose.
- **Taxes by state.** Another rate in each state or province, and a tax out of several parts, like GST and QST in Quebec. Every part stands on the bill with its exact rate. All of Canada is written with one button.
- **How near you are.** What you sold to people in other countries of the EU this year, beside the 10,000 euros where the rules change. For each state the sum from which it wants tax, and how far you are.
- **Without tax.** Resellers, schools, companies outside the EU: whoever showed you a paper, until the day you say, with the reason on the bill.
- **Companies.** A VAT number is checked at the register of the EU (VIES) at once and again every month. Whoever has a valid one in another country of the EU than you pays no tax to you, and the bill says why. When the register does not answer, there is tax on the bill until it does.
- **Terms.** Any number of papers to tick before buying, for all products or only some. Every version stays, so you can show what somebody agreed to, when, and with which order. When the words change, customers can be asked again.
- **Taxes by country**, for each quarter, with a file for your tax adviser. Companies stand in a list of their own, by number.
- **Prices that follow the exchange rate.** You write them in one money, the others follow every day, week or month, with something on top for the bank and an ending like .99. A price you changed by hand stays. When a rate jumps by more than 20 %, nothing is written until you have looked.
- **Bills stay as they are.** The tax of a paid bill never changes, whatever you do to the rates later.
- Seven languages, and it looks like your theme. With Bloxent Roost it takes every design.

<!-- pictures -->
## In pictures

### Country and tax

People say where they live, companies give their number.

![The page Country and tax](art/page.webp)

### Regions

Other money, another language, other products, or not served at all.

![The list of regions](art/regions.webp)

### Taxes by state

Another rate in each state or province, or one tax out of several parts.

![The list of taxes by state](art/states.webp)

### Prices that follow the exchange rate

You write them in one money, the others follow by themselves.

![The list of money that follows](art/prices.webp)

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

Tried with Paymenter 1.6.3, with the real answer of the European Central Bank.

## Good to know

- This is a tool, not advice. Which rate is right for you, and what your terms must say, tells you somebody who knows the law of your country.
- The rates are those europa.eu gave on 13 July 2026. They change now and then: look at them before you use them.
- If your prices have the tax in them, a company without tax pays the same as everybody else, and all of it is yours. If you want them to pay less, let Paymenter add the tax on top of the price.
- The rates outside the EU and those of Canada are from public lists of 1 January 2027. Countries with more than one normal rate are left out on purpose: write those yourself. For the states of the USA there are no ready rates, because they differ from town to town.
- Take tax only where you have to: mostly in your own country, and where you are registered.
- The exchange rates are the reference rates of the European Central Bank, for about 30 kinds of money. Your shop asks for them a few times a day. For other money write your own rate. Services people have already keep their price.
- The country is what people say. Behind Cloudflare the country they were seen from is kept beside it: put `CF-IPCountry` into the settings. Do that only if Cloudflare is really in front of your shop, or people can send you any country they like.
- Nobody is moved into a money in which you have no prices. The list of regions tells you how many are missing.
- To check a number, the country, the number and your own number are sent to the European Commission. Nothing else leaves your shop.
- When Bloxent Guard is there too, a company goes into the file of a customer and is deleted with the account.

## Test it

`tests/run.sh <container>` runs all checks in a local Paymenter and undoes everything. Never on a shop with customers.
