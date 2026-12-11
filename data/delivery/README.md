# DHD Livraison — delivery data for import

Source: the owner's DHD rate sheet "Frais livraison | LD 162 - ECOTRACK" (PDF, received 2026-11-29). Prices in DZD, unchanged.

- `dhd-wilayas.csv` → *Déco Store > Livraison > Wilayas et communes* (import geography). 54 wilayas: Arabic official name + the sheet's French name. No communes (the sheet has none; the order form then asks for the wilaya only).
- `dhd-tarifs.csv` → *Déco Store > Livraison > Tarifs* (import rates). `home` = à domicile, `office` = stop desk.

Left out on purpose:
- 33 Illizi: its line is covered by a banner in the PDF, prices unreadable. Add it once the owner confirms them.
- 50 Bordj Badji Mokhtar, 54 In Guezzam, 56 Djanet: not in the sheet (not served).
- Stop desk for 52 Beni Abbes and 57 El M'Ghair: 0 in the sheet = no stop desk (a 0 rate would mean free delivery in the store).

Not imported (not customer prices): pickup, exchange, collection and return (50 DA) fees; weight surcharge of 50 DA per kg above 5 kg (the store does not support weight bands yet).
