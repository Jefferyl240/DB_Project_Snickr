-- ============================================================
-- Clear existing sample data
-- ============================================================

DELETE FROM messages;
DELETE FROM channel_invitations;
DELETE FROM channel_membership;
DELETE FROM channels;
DELETE FROM workspace_invitation;
DELETE FROM workspace_admins;
DELETE FROM workspace_memberships;
DELETE FROM workspaces;
DELETE FROM users;

-- Reset SERIAL counters
ALTER SEQUENCE users_uid_seq RESTART WITH 1;
ALTER SEQUENCE workspaces_wid_seq RESTART WITH 1;
ALTER SEQUENCE channels_ch_id_seq RESTART WITH 1;
ALTER SEQUENCE workspace_invitation_invitation_id_seq RESTART WITH 1;
ALTER SEQUENCE channel_invitations_invitation_id_seq RESTART WITH 1;
ALTER SEQUENCE messages_mid_seq RESTART WITH 1;

-- ============================================================
-- Users
-- ============================================================

INSERT INTO users (uname, email, nickname, pwd_hash, created_at)
VALUES
('alice', 'alice@nyu.edu', 'Alice', 'hash_alice', CURRENT_TIMESTAMP),
('bob', 'bob@nyu.edu', 'Bob', 'hash_bob', CURRENT_TIMESTAMP),
('carol', 'carol@nyu.edu', 'Carol', 'hash_carol', CURRENT_TIMESTAMP),
('dave', 'dave@nyu.edu', 'Dave', 'hash_dave', CURRENT_TIMESTAMP),
('erin', 'erin@example.com', 'Erin', 'hash_erin', CURRENT_TIMESTAMP);

-- ============================================================
-- Workspaces
-- ============================================================

INSERT INTO workspaces (wname, description, creator_id, created_at)
VALUES
('NYU CS6083 Project Team', 'Workspace for the database project team.', 1, CURRENT_TIMESTAMP),
('Coop Board', 'Workspace for building coop board discussions.', 3, CURRENT_TIMESTAMP);

-- ============================================================
-- Workspace Memberships
-- ============================================================

-- Workspace 1 members: Alice, Bob, Carol, Dave
INSERT INTO workspace_memberships (wid, uid, joined_at)
VALUES
(1, 1, CURRENT_TIMESTAMP),
(1, 2, CURRENT_TIMESTAMP),
(1, 3, CURRENT_TIMESTAMP),
(1, 4, CURRENT_TIMESTAMP);

-- Workspace 2 members: Carol, Erin
INSERT INTO workspace_memberships (wid, uid, joined_at)
VALUES
(2, 3, CURRENT_TIMESTAMP),
(2, 5, CURRENT_TIMESTAMP);

-- ============================================================
-- Workspace Admins
-- ============================================================

-- Workspace 1 admins: Alice, Bob
INSERT INTO workspace_admins (wid, uid, assigned_at)
VALUES
(1, 1, CURRENT_TIMESTAMP),
(1, 2, CURRENT_TIMESTAMP);

-- Workspace 2 admin: Carol
INSERT INTO workspace_admins (wid, uid, assigned_at)
VALUES
(2, 3, CURRENT_TIMESTAMP);

-- ============================================================
-- Workspace Invitations
-- ============================================================

-- Alice invites Erin to workspace 1, but Erin has not accepted yet
INSERT INTO workspace_invitation (wid, invited_uid, invited_by, invited_at, status)
VALUES
(1, 5, 1, CURRENT_TIMESTAMP - INTERVAL '3 days', 'pending');

-- ============================================================
-- Channels
-- ============================================================

-- Workspace 1 channels
INSERT INTO channels (wid, chname, chtype, creator_id, created_at)
VALUES
(1, 'general', 'public', 1, CURRENT_TIMESTAMP),
(1, 'database', 'public', 2, CURRENT_TIMESTAMP),
(1, 'private-design', 'private', 1, CURRENT_TIMESTAMP),
(1, 'direct-alice-carol', 'direct', 1, CURRENT_TIMESTAMP);

-- Workspace 2 channel
INSERT INTO channels (wid, chname, chtype, creator_id, created_at)
VALUES
(2, 'announcements', 'public', 3, CURRENT_TIMESTAMP);

-- ============================================================
-- Channel Memberships
-- ============================================================

-- ch_id 1: general
INSERT INTO channel_membership (ch_id, wid, uid, joined_at)
VALUES
(1, 1, 1, CURRENT_TIMESTAMP),
(1, 1, 2, CURRENT_TIMESTAMP),
(1, 1, 3, CURRENT_TIMESTAMP);

-- ch_id 2: database
INSERT INTO channel_membership (ch_id, wid, uid, joined_at)
VALUES
(2, 1, 1, CURRENT_TIMESTAMP),
(2, 1, 2, CURRENT_TIMESTAMP),
(2, 1, 4, CURRENT_TIMESTAMP);

-- ch_id 3: private-design
INSERT INTO channel_membership (ch_id, wid, uid, joined_at)
VALUES
(3, 1, 1, CURRENT_TIMESTAMP),
(3, 1, 2, CURRENT_TIMESTAMP);

-- ch_id 4: direct-alice-carol
INSERT INTO channel_membership (ch_id, wid, uid, joined_at)
VALUES
(4, 1, 1, CURRENT_TIMESTAMP),
(4, 1, 3, CURRENT_TIMESTAMP);

-- ch_id 5: announcements
INSERT INTO channel_membership (ch_id, wid, uid, joined_at)
VALUES
(5, 2, 3, CURRENT_TIMESTAMP),
(5, 2, 5, CURRENT_TIMESTAMP);

-- ============================================================
-- Channel Invitations
-- ============================================================

-- Dave was invited to general more than 5 days ago, but has not joined
INSERT INTO channel_invitations (ch_id, wid, invited_user_id, invited_by, invited_at, status)
VALUES
(1, 1, 4, 1, CURRENT_TIMESTAMP - INTERVAL '7 days', 'pending');

-- Carol was invited to database more than 5 days ago, but has not joined
INSERT INTO channel_invitations (ch_id, wid, invited_user_id, invited_by, invited_at, status)
VALUES
(2, 1, 3, 2, CURRENT_TIMESTAMP - INTERVAL '8 days', 'pending');

-- Dave was invited to private-design recently, so this should not count for the “more than 5 days ago” query
INSERT INTO channel_invitations (ch_id, wid, invited_user_id, invited_by, invited_at, status)
VALUES
(3, 1, 4, 1, CURRENT_TIMESTAMP - INTERVAL '2 days', 'pending');

-- ============================================================
-- Messages
-- ============================================================

-- general channel messages
INSERT INTO messages (ch_id, sender_id, body, posted_at)
VALUES
(1, 1, 'Welcome to the general channel.', CURRENT_TIMESTAMP - INTERVAL '6 days'),
(1, 2, 'Please remember to review the project requirements.', CURRENT_TIMESTAMP - INTERVAL '5 days'),
(1, 3, 'I found a diagram with perpendicular lines for the ER example.', CURRENT_TIMESTAMP - INTERVAL '4 days');

-- database channel messages
INSERT INTO messages (ch_id, sender_id, body, posted_at)
VALUES
(2, 2, 'We need to test all SQL queries carefully.', CURRENT_TIMESTAMP - INTERVAL '3 days'),
(2, 4, 'The perpendicular keyword appears in this database message.', CURRENT_TIMESTAMP - INTERVAL '2 days');

-- private-design channel messages
INSERT INTO messages (ch_id, sender_id, body, posted_at)
VALUES
(3, 1, 'Private design decision: keep the schema space efficient.', CURRENT_TIMESTAMP - INTERVAL '1 day'),
(3, 2, 'This private message also mentions perpendicular access control.', CURRENT_TIMESTAMP - INTERVAL '20 hours');

-- direct channel messages
INSERT INTO messages (ch_id, sender_id, body, posted_at)
VALUES
(4, 1, 'Hi Carol, can you review the ER diagram?', CURRENT_TIMESTAMP - INTERVAL '10 hours'),
(4, 3, 'Sure, I will check the direct channel design.', CURRENT_TIMESTAMP - INTERVAL '9 hours');

-- coop board announcements
INSERT INTO messages (ch_id, sender_id, body, posted_at)
VALUES
(5, 3, 'Coop board meeting is scheduled for Friday.', CURRENT_TIMESTAMP - INTERVAL '2 days'),
(5, 5, 'The lobby wall has perpendicular support beams.', CURRENT_TIMESTAMP - INTERVAL '1 day');