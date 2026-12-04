import argparse
import asyncio
import os
import shutil
from pathlib import Path

from llama_index.core import Settings, SimpleDirectoryReader, StorageContext, VectorStoreIndex, load_index_from_storage
from llama_index.core.text_splitter import SentenceSplitter
from llama_index.embeddings.ollama import OllamaEmbedding
from llama_index.llms.ollama import Ollama

AGENT_DIR = Path(__file__).parent
KNOWLEDGE_BASE_PATH = AGENT_DIR / "knowledge.md"
STORAGE_PATH = AGENT_DIR / "storage"

EMBED_MODEL_NAME = "nomic-embed-text"
CHAT_MODEL_NAME = os.getenv("CHAT_MODEL_NAME", "qwen2.5:1.5b")
OLLAMA_BASE_URL = "http://localhost:11434"


def build_index() -> VectorStoreIndex:
    Settings.embed_model = OllamaEmbedding(model_name=EMBED_MODEL_NAME, base_url=OLLAMA_BASE_URL)

    documents = SimpleDirectoryReader(input_files=[str(KNOWLEDGE_BASE_PATH)]).load_data()
    nodes = SentenceSplitter(chunk_size=200, chunk_overlap=20).get_nodes_from_documents(documents)
    storage_context = StorageContext.from_defaults()
    index = VectorStoreIndex(nodes, storage_context=storage_context)
    storage_context.persist(persist_dir=str(STORAGE_PATH))
    return index


def rebuild_index() -> VectorStoreIndex:
    if STORAGE_PATH.exists():
        shutil.rmtree(STORAGE_PATH)
    return build_index()


def load_index() -> VectorStoreIndex:
    if not STORAGE_PATH.exists():
        raise FileNotFoundError(
            f"No index found at {STORAGE_PATH}. Run 'python {Path(__file__).name} --build' first."
        )
    Settings.embed_model = OllamaEmbedding(model_name=EMBED_MODEL_NAME, base_url=OLLAMA_BASE_URL)
    storage_context = StorageContext.from_defaults(persist_dir=str(STORAGE_PATH))
    return load_index_from_storage(storage_context=storage_context)


def build_chat_model() -> Ollama:
    return Ollama(model=CHAT_MODEL_NAME, base_url=OLLAMA_BASE_URL, request_timeout=600.0)


async def run_agent() -> None:
    index = load_index()
    Settings.llm = build_chat_model()
    query_engine = index.as_query_engine(similarity_top_k=3)

    print("Agent mode. Type /quit to exit.\n")
    while True:
        message = input("You: ").strip()
        if not message:
            continue
        if message == "/quit":
            break
        response = await query_engine.aquery(message)
        print(f"Bloom: {response}\n")


def main() -> None:
    parser = argparse.ArgumentParser(description="Bloom knowledge base agent")
    parser.add_argument("--build", action="store_true", help="build the vector index from knowledge.md and persist it to storage/")
    parser.add_argument("--rebuild", action="store_true", help="delete existing storage, then build the index from scratch")
    parser.add_argument("--agent", action="store_true", help="run the interactive RAG agent loop")
    arguments = parser.parse_args()

    if arguments.agent:
        asyncio.run(run_agent())
        return

    if not (arguments.build or arguments.rebuild):
        parser.print_help()
        return

    if arguments.rebuild:
        rebuild_index()
    else:
        build_index()
    print(f"Knowledge base indexed and persisted to {STORAGE_PATH}")


if __name__ == "__main__":
    main()
