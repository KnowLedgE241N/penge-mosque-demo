create extension if not exists pgcrypto;

create table if not exists donations (
  id uuid primary key default gen_random_uuid(),
  stripe_session_id text unique not null,
  stripe_payment_intent_id text,
  amount_pence integer not null,
  currency text not null default 'gbp',
  purpose text,
  donor_name text,
  donor_email text,
  donor_address text,
  donor_postcode text,
  gift_aid_requested boolean not null default false,
  gift_aid_scope text,
  paid boolean not null default false,
  paid_at timestamptz,
  created_at timestamptz not null default now()
);

create table if not exists giftaid_declarations (
  id uuid primary key default gen_random_uuid(),
  donation_id uuid not null references donations(id) on delete cascade,
  donor_name text not null,
  donor_email text,
  donor_address text not null,
  donor_postcode text not null,
  charity_name text not null,
  declaration_text text not null,
  declaration_scope text,
  uk_taxpayer_confirmed boolean not null default true,
  declared_at timestamptz not null default now()
);

create index if not exists donations_paid_at_idx on donations (paid_at);
create index if not exists giftaid_donation_id_idx on giftaid_declarations (donation_id);
