-- Run only after the panel.rapi member flow has been verified.
-- Member data must live in panel.rapi; api-server keeps only optional memberId links.

DROP TABLE IF EXISTS `rapi_members`;
