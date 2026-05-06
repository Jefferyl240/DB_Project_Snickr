DROP TABLE IF EXISTS messages CASCADE;
DROP TABLE IF EXISTS channel_invitations CASCADE;
DROP TABLE IF EXISTS channel_membership CASCADE;
DROP TABLE IF EXISTS channels CASCADE;
DROP TABLE IF EXISTS workspace_invitation CASCADE;
DROP TABLE IF EXISTS workspace_admins CASCADE;
DROP TABLE IF EXISTS workspace_memberships CASCADE;
DROP TABLE IF EXISTS workspaces CASCADE;
DROP TABLE IF EXISTS users CASCADE;
DROP TABLE IF EXISTS direct_channel_pairs CASCADE;


CREATE TABLE users (
    uid         SERIAL PRIMARY KEY,
    uname       VARCHAR(50) NOT NULL UNIQUE,
    email       VARCHAR(255) NOT NULL UNIQUE,
    nickname    VARCHAR(100),
    pwd_hash    VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);


CREATE TABLE workspaces (
    wid          SERIAL PRIMARY KEY,
    wname        VARCHAR(100) NOT NULL,
    description  TEXT,
    creator_id   INTEGER NOT NULL,
    created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_workspace_creator
        FOREIGN KEY (creator_id)
        REFERENCES users(uid)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_workspace_creator_name
        UNIQUE (creator_id, wname)
);


CREATE TABLE workspace_memberships (
    wid        INTEGER NOT NULL,
    uid        INTEGER NOT NULL,
    joined_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (wid, uid),

    CONSTRAINT fk_workspace_membership_workspace
        FOREIGN KEY (wid)
        REFERENCES workspaces(wid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_workspace_membership_user
        FOREIGN KEY (uid)
        REFERENCES users(uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);


CREATE TABLE workspace_admins (
    wid          INTEGER NOT NULL,
    uid          INTEGER NOT NULL,
    assigned_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (wid, uid),

    CONSTRAINT fk_workspace_admin_workspace
        FOREIGN KEY (wid)
        REFERENCES workspaces(wid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_workspace_admin_user
        FOREIGN KEY (uid)
        REFERENCES users(uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_workspace_admin_membership
        FOREIGN KEY (wid, uid)
        REFERENCES workspace_memberships(wid, uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);


CREATE TABLE workspace_invitation (
    invitation_id  SERIAL PRIMARY KEY,
    wid            INTEGER NOT NULL,
    invited_uid    INTEGER NOT NULL,
    invited_by     INTEGER NOT NULL,
    invited_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status         VARCHAR(20) NOT NULL DEFAULT 'pending',

    CONSTRAINT chk_workspace_invitation_status
        CHECK (status IN ('pending', 'accepted', 'declined')),

    CONSTRAINT fk_workspace_invitation_workspace
        FOREIGN KEY (wid)
        REFERENCES workspaces(wid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_workspace_invitation_invited_user
        FOREIGN KEY (invited_uid)
        REFERENCES users(uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_workspace_invitation_invited_by
        FOREIGN KEY (invited_by)
        REFERENCES users(uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_workspace_invitation_admin
        FOREIGN KEY (wid, invited_by)
        REFERENCES workspace_admins(wid, uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT uq_workspace_invitation_user_status
        UNIQUE (wid, invited_uid, status)
);


CREATE TABLE channels (
    ch_id       SERIAL PRIMARY KEY,
    wid         INTEGER NOT NULL,
    chname      VARCHAR(100) NOT NULL,
    chtype      VARCHAR(20) NOT NULL,
    creator_id  INTEGER NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_channel_type
        CHECK (chtype IN ('public', 'private', 'direct')),

    CONSTRAINT fk_channel_workspace
        FOREIGN KEY (wid)
        REFERENCES workspaces(wid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_channel_creator
        FOREIGN KEY (creator_id)
        REFERENCES users(uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_channel_creator_workspace_member
        FOREIGN KEY (wid, creator_id)
        REFERENCES workspace_memberships(wid, uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT uq_channel_name_per_workspace
        UNIQUE (wid, chname),

    CONSTRAINT uq_channels_chid_wid
        UNIQUE (ch_id, wid)
);


CREATE TABLE channel_membership (
    ch_id      INTEGER NOT NULL,
    wid        INTEGER NOT NULL,
    uid        INTEGER NOT NULL,
    joined_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (ch_id, uid),

    CONSTRAINT fk_channel_membership_channel
        FOREIGN KEY (ch_id)
        REFERENCES channels(ch_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_channel_membership_channel_workspace
        FOREIGN KEY (ch_id, wid)
        REFERENCES channels(ch_id, wid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_channel_membership_workspace_member
        FOREIGN KEY (wid, uid)
        REFERENCES workspace_memberships(wid, uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);


CREATE TABLE channel_invitations (
    invitation_id    SERIAL PRIMARY KEY,
    ch_id            INTEGER NOT NULL,
    wid              INTEGER NOT NULL,
    invited_user_id  INTEGER NOT NULL,
    invited_by       INTEGER NOT NULL,
    invited_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status           VARCHAR(20) NOT NULL DEFAULT 'pending',

    CONSTRAINT chk_channel_invitation_status
        CHECK (status IN ('pending', 'accepted', 'declined')),

    CONSTRAINT fk_channel_invitation_channel_workspace
        FOREIGN KEY (ch_id, wid)
        REFERENCES channels(ch_id, wid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_channel_invited_user_workspace_member
        FOREIGN KEY (wid, invited_user_id)
        REFERENCES workspace_memberships(wid, uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_channel_invited_by_channel_member
        FOREIGN KEY (ch_id, invited_by)
        REFERENCES channel_membership(ch_id, uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT uq_channel_invitation_user_status
        UNIQUE (ch_id, invited_user_id, status)
);


CREATE TABLE messages (
    mid        SERIAL PRIMARY KEY,
    ch_id      INTEGER NOT NULL,
    sender_id  INTEGER NOT NULL,
    body       TEXT NOT NULL,
    posted_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_message_channel
        FOREIGN KEY (ch_id)
        REFERENCES channels(ch_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_message_sender_channel_member
        FOREIGN KEY (ch_id, sender_id)
        REFERENCES channel_membership(ch_id, uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE
);

CREATE TABLE direct_channel_pairs (
    ch_id INTEGER PRIMARY KEY,
    user1_id INTEGER NOT NULL,
    user2_id INTEGER NOT NULL,

    CONSTRAINT fk_direct_channel
        FOREIGN KEY (ch_id)
        REFERENCES channels(ch_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_direct_user1
        FOREIGN KEY (user1_id)
        REFERENCES users(uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_direct_user2
        FOREIGN KEY (user2_id)
        REFERENCES users(uid)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT chk_direct_users_different
        CHECK (user1_id <> user2_id),

    CONSTRAINT chk_direct_user_order
        CHECK (user1_id < user2_id),

    CONSTRAINT uq_direct_pair
        UNIQUE (user1_id, user2_id)
);

CREATE INDEX idx_workspaces_creator_id
    ON workspaces(creator_id);

CREATE INDEX idx_workspace_memberships_uid
    ON workspace_memberships(uid);

CREATE INDEX idx_workspace_admins_uid
    ON workspace_admins(uid);

CREATE INDEX idx_workspace_invitation_invited_uid
    ON workspace_invitation(invited_uid);

CREATE INDEX idx_channels_wid
    ON channels(wid);

CREATE INDEX idx_channel_membership_uid
    ON channel_membership(uid);

CREATE INDEX idx_channel_invitations_invited_user_id
    ON channel_invitations(invited_user_id);

CREATE INDEX idx_messages_ch_id_posted_at
    ON messages(ch_id, posted_at);

CREATE INDEX idx_messages_sender_id
    ON messages(sender_id);

CREATE INDEX idx_messages_body
    ON messages USING GIN (to_tsvector('english', body));
