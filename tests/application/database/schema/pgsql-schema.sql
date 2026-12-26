CREATE TABLE public.postgres_settings (
    id bigint NOT NULL,
    uuid uuid DEFAULT gen_random_uuid() NOT NULL,
    key character varying(255) NOT NULL,
    value jsonb,
    active boolean DEFAULT true NOT NULL,
    expires_at timestamp(0) without time zone NOT NULL
);
