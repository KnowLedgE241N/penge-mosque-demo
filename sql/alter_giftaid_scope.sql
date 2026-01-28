alter table donations
  add column if not exists gift_aid_scope text;

alter table giftaid_declarations
  add column if not exists declaration_scope text;
